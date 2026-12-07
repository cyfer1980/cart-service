<?php

declare(strict_types=1);

namespace app\services;

use app\dto\AppliedDiscount;
use app\dto\CalculatedCart;
use app\dto\CalculatedLine;
use app\dto\CalculatedPayment;
use app\dto\CartInput;
use app\dto\Catalog;
use app\dto\Product;
use app\dto\PromoCode;
use app\dto\PromoNotice;
use app\exceptions\CartException;
use app\exceptions\CatalogException;
use app\exceptions\ErrorCode;
use app\repositories\CatalogRepository;

/**
 * Считает корзину в фиксированном порядке скидок.
 *
 * Сначала акция категории и скидка зарегистрированного покупателя.
 * Промокод применяется к уже уменьшенной сумме, но не к позиции с акцией категории.
 * Порог промокода берётся со всей суммы после предыдущих скидок, включая эти позиции.
 * Подарок, доставка и распределение оплаты зависят от суммы после всех скидок.
 */
final class CartCalculationService
{
    public function __construct(
        private readonly CatalogRepository $catalogs,
        private readonly DiscountCalculator $discounts,
        private readonly PromoCodeService $promoCodes,
        private readonly GiftCalculator $gifts,
        private readonly DeliveryCalculator $delivery,
        private readonly PaymentSplitter $payments,
    ) {
    }

    public function calculate(CartInput $input): CalculatedCart
    {
        $catalog = $this->catalogs->load();

        $priced = $this->priceItems($catalog, $input);
        $promo = $this->resolvePromo($catalog, $input->promoCode, $priced['eligibleAmount']);
        $lines = $promo['code'] === null
            ? $priced['lines']
            : $this->applyPromo($priced['lines'], $promo['code']);
        $totals = $this->summarize($lines);

        return new CalculatedCart(
            $lines,
            $totals['originalTotal'],
            $totals['categoryDiscount'],
            $totals['customerDiscount'],
            $totals['promoDiscount'],
            $totals['productsTotal'],
            $this->gifts->choose($catalog, $totals['productsTotal']),
            $this->delivery->calculate($catalog, $input->delivery, $totals['productsTotal']),
            $this->paymentsFor($catalog, $totals['productsTotal'], $totals['weights']),
            $promo['notice'],
        );
    }

    /**
     * Позиции после акции категории и скидки покупателя, ещё без промокода.
     *
     * Сумма этих позиций — база для порога промокода. Сам промокод
     * в неё не входит, иначе скидка влияла бы на собственное условие.
     *
     * @return array{lines: list<CalculatedLine>, eligibleAmount: int}
     */
    private function priceItems(Catalog $catalog, CartInput $input): array
    {
        /** @var list<CalculatedLine> $lines */
        $lines = [];
        $eligibleAmount = 0;

        foreach ($input->items as $item) {
            $product = $this->purchasableProduct($catalog, $item->productId);
            $originalTotal = $product->price * $item->quantity;
            $priced = $this->discounts->applyBeforePromo(
                $catalog,
                $product,
                $originalTotal,
                $input->registered,
            );
            $eligibleAmount += $priced['amount'];
            $lines[] = new CalculatedLine(
                $product->id,
                $product->name,
                $item->quantity,
                $product->price,
                $originalTotal,
                $priced['discounts'],
                $priced['amount'],
                $product->legalEntityId,
                $priced['categoryPromotionApplied'],
            );
        }

        return ['lines' => $lines, 'eligibleAmount' => $eligibleAmount];
    }

    /**
     * Отсутствующий в каталоге код не останавливает расчёт: клиент получает уведомление.
     * Неактивный, недействующий и не добравший сумму код по-прежнему завершают расчёт ошибкой.
     *
     * @return array{code: PromoCode|null, notice: PromoNotice|null}
     */
    private function resolvePromo(Catalog $catalog, ?string $code, int $eligibleAmount): array
    {
        if ($code === null) {
            return ['code' => null, 'notice' => null];
        }

        $promo = $this->promoCodes->findApplicable($catalog, $code, $eligibleAmount);
        if ($promo === null) {
            return ['code' => null, 'notice' => $this->promoCodes->notFound($code)];
        }

        return ['code' => $promo, 'notice' => null];
    }

    /**
     * Процент промокода берётся от суммы строки после предыдущих скидок.
     * Позиция с акцией категории этот процент не получает.
     * Нулевая скидка после округления до рубля в список скидок не попадает.
     *
     * @param list<CalculatedLine> $lines
     * @return list<CalculatedLine>
     */
    private function applyPromo(array $lines, PromoCode $promo): array
    {
        $withPromo = [];
        foreach ($lines as $line) {
            if ($line->categoryPromotionApplied) {
                $withPromo[] = $line;
                continue;
            }

            $next = Money::applyPercent($line->finalTotal, $promo->percent);
            $discountAmount = $line->finalTotal - $next;
            $discounts = $line->discounts;
            if ($discountAmount > 0) {
                $discounts[] = new AppliedDiscount(
                    AppliedDiscount::TYPE_PROMO,
                    $promo->percent,
                    $discountAmount,
                    null,
                    $promo->code,
                );
            }
            $withPromo[] = new CalculatedLine(
                $line->productId,
                $line->name,
                $line->quantity,
                $line->unitPrice,
                $line->originalTotal,
                $discounts,
                $next,
                $line->legalEntityId,
                false,
            );
        }

        return $withPromo;
    }

    /**
     * Вес юрлица — сумма его строк после всех скидок.
     * По этим весам оплата делится между юрлицами.
     *
     * @param list<CalculatedLine> $lines
     * @return array{
     *     originalTotal: int,
     *     categoryDiscount: int,
     *     customerDiscount: int,
     *     promoDiscount: int,
     *     productsTotal: int,
     *     weights: array<int, int>
     * }
     */
    private function summarize(array $lines): array
    {
        $originalTotal = 0;
        $categoryDiscount = 0;
        $customerDiscount = 0;
        $promoDiscount = 0;
        $productsTotal = 0;
        /** @var array<int, int> $weights */
        $weights = [];

        foreach ($lines as $line) {
            $originalTotal += $line->originalTotal;
            $productsTotal += $line->finalTotal;
            $weights[$line->legalEntityId] = ($weights[$line->legalEntityId] ?? 0) + $line->finalTotal;
            foreach ($line->discounts as $discount) {
                if ($discount->type === AppliedDiscount::TYPE_CATEGORY) {
                    $categoryDiscount += $discount->amount;
                } elseif ($discount->type === AppliedDiscount::TYPE_REGISTERED) {
                    $customerDiscount += $discount->amount;
                } elseif ($discount->type === AppliedDiscount::TYPE_PROMO) {
                    $promoDiscount += $discount->amount;
                }
            }
        }

        return [
            'originalTotal' => $originalTotal,
            'categoryDiscount' => $categoryDiscount,
            'customerDiscount' => $customerDiscount,
            'promoDiscount' => $promoDiscount,
            'productsTotal' => $productsTotal,
            'weights' => $weights,
        ];
    }

    /**
     * Нулевые доли в ответ не попадают.
     * Неизвестное юрлицо — ошибка целостности каталога, а не ошибка состава корзины.
     *
     * @param array<int, int> $weights
     * @return list<CalculatedPayment>
     */
    private function paymentsFor(Catalog $catalog, int $productsTotal, array $weights): array
    {
        $shares = $this->payments->split($productsTotal, $weights);
        $paymentRows = [];
        foreach ($shares as $legalEntityId => $amount) {
            if ($amount <= 0) {
                continue;
            }
            $entity = $catalog->legalEntity($legalEntityId);
            if ($entity === null) {
                throw new CatalogException("Неизвестное юридическое лицо $legalEntityId.");
            }
            $paymentRows[] = new CalculatedPayment($entity->id, $entity->name, $amount);
        }

        return $paymentRows;
    }

    private function purchasableProduct(Catalog $catalog, int $productId): Product
    {
        $product = $catalog->product($productId);
        if ($product === null) {
            throw new CartException(
                ErrorCode::PRODUCT_NOT_FOUND,
                'Товар не найден',
                404,
                ['product_id' => $productId],
            );
        }
        if (!$product->isActive) {
            throw new CartException(
                ErrorCode::PRODUCT_INACTIVE,
                'Товар неактивен',
                422,
                ['product_id' => $productId],
            );
        }

        return $product;
    }
}
