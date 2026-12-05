<?php

declare(strict_types=1);

namespace app\services;

use app\dto\AppliedDiscount;
use app\dto\CalculatedCart;
use app\dto\CalculatedLine;
use app\dto\CalculatedPayment;
use app\dto\CartInput;
use app\exceptions\CartException;
use app\exceptions\CatalogException;
use app\exceptions\ErrorCode;
use app\repositories\CatalogRepository;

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

        /** @var list<CalculatedLine> $lines */
        $lines = [];
        $eligibleAmount = 0;

        foreach ($input->items as $item) {
            $product = $catalog->product($item->productId);
            if ($product === null) {
                throw new CartException(
                    ErrorCode::PRODUCT_NOT_FOUND,
                    'Товар не найден',
                    404,
                    ['product_id' => $item->productId],
                );
            }
            if (!$product->isActive) {
                throw new CartException(
                    ErrorCode::PRODUCT_INACTIVE,
                    'Товар неактивен',
                    422,
                    ['product_id' => $item->productId],
                );
            }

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
            );
        }

        $promo = null;
        $promoNotice = null;
        if ($input->promoCode !== null) {
            $promo = $this->promoCodes->findApplicable($catalog, $input->promoCode, $eligibleAmount);
            if ($promo === null) {
                $promoNotice = $this->promoCodes->notFound($input->promoCode);
            }
        }

        if ($promo !== null) {
            $withPromo = [];
            foreach ($lines as $line) {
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
                );
            }
            $lines = $withPromo;
        }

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

        return new CalculatedCart(
            $lines,
            $originalTotal,
            $categoryDiscount,
            $customerDiscount,
            $promoDiscount,
            $productsTotal,
            $this->gifts->choose($catalog, $productsTotal),
            $this->delivery->calculate($catalog, $input->delivery, $productsTotal),
            $paymentRows,
            $promoNotice,
        );
    }
}
