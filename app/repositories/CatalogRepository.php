<?php

declare(strict_types=1);

namespace app\repositories;

use app\dto\Catalog;
use app\dto\Category;
use app\dto\CategoryPromotion;
use app\dto\DeliveryMethod;
use app\dto\GiftOffer;
use app\dto\LegalEntity;
use app\dto\Product;
use app\dto\PromoCode;
use app\exceptions\CatalogException;
use DateTimeImmutable;
use DateTimeZone;

final class CatalogRepository
{
    public function __construct(private readonly string $path)
    {
    }

    public function load(): Catalog
    {
        if (!is_file($this->path)) {
            throw new CatalogException('Файл каталога не найден.');
        }

        $raw = file_get_contents($this->path);
        if ($raw === false) {
            throw new CatalogException('Не удалось прочитать файл каталога.');
        }

        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new CatalogException('Каталог содержит некорректный JSON.', 0, $exception);
        }

        if (!is_array($data)) {
            throw new CatalogException('Каталог должен быть JSON-объектом.');
        }

        $legalEntities = $this->legalEntities($data);
        $categories = $this->categories($data);
        $products = $this->products($data, $legalEntities, $categories);
        $promotions = $this->promotions($data, $categories);
        $promoCodes = $this->promoCodes($data);
        $gifts = $this->gifts($data);
        $delivery = $this->delivery($data);
        $registeredPercent = $this->registeredPercent($data);

        return new Catalog(
            $legalEntities,
            $categories,
            $products,
            $promotions,
            $promoCodes,
            $gifts,
            $delivery,
            $registeredPercent,
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, LegalEntity>
     */
    private function legalEntities(array $data): array
    {
        $rows = $this->section($data, 'legal_entities');
        $result = [];
        foreach ($rows as $index => $row) {
            $row = $this->object($row, "legal_entities[$index]");
            $id = $this->int($row, 'id', "legal_entities[$index]");
            $name = $this->string($row, 'name', "legal_entities[$index]");
            if (isset($result[$id])) {
                throw new CatalogException("Дублируется юридическое лицо $id.");
            }
            $result[$id] = new LegalEntity($id, $name);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<int, Category>
     */
    private function categories(array $data): array
    {
        $rows = $this->section($data, 'categories');
        $result = [];
        foreach ($rows as $index => $row) {
            $row = $this->object($row, "categories[$index]");
            $id = $this->int($row, 'id', "categories[$index]");
            if (isset($result[$id])) {
                throw new CatalogException("Дублируется категория $id.");
            }
            $parent = $row['parent_id'] ?? null;
            if ($parent !== null && !is_int($parent)) {
                throw new CatalogException("categories[$index].parent_id должен быть целым числом или null.");
            }
            $result[$id] = new Category(
                $id,
                $this->string($row, 'name', "categories[$index]"),
                $parent,
                $this->bool($row, 'is_active', "categories[$index]"),
            );
        }

        foreach ($result as $category) {
            $seen = [];
            $current = $category->parentId;
            while ($current !== null) {
                if (isset($seen[$current]) || $current === $category->id) {
                    throw new CatalogException("Цикл в дереве категорий у категории {$category->id}.");
                }
                if (!isset($result[$current])) {
                    throw new CatalogException("У категории {$category->id} нет родителя $current.");
                }
                $seen[$current] = true;
                $current = $result[$current]->parentId;
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, LegalEntity> $legalEntities
     * @param array<int, Category> $categories
     * @return array<int, Product>
     */
    private function products(array $data, array $legalEntities, array $categories): array
    {
        $rows = $this->section($data, 'products');
        $result = [];
        foreach ($rows as $index => $row) {
            $row = $this->object($row, "products[$index]");
            $id = $this->int($row, 'id', "products[$index]");
            if (isset($result[$id])) {
                throw new CatalogException("Дублируется товар $id.");
            }
            $price = $this->int($row, 'price', "products[$index]");
            if ($price < 0) {
                throw new CatalogException("Отрицательная цена у товара $id.");
            }
            $legalEntityId = $this->int($row, 'legal_entity_id', "products[$index]");
            if (!isset($legalEntities[$legalEntityId])) {
                throw new CatalogException("У товара $id неизвестное юридическое лицо $legalEntityId.");
            }
            if (!isset($row['category_ids']) || !is_array($row['category_ids']) || !array_is_list($row['category_ids'])) {
                throw new CatalogException("products[$index].category_ids должен быть массивом.");
            }
            $categoryIds = [];
            foreach ($row['category_ids'] as $categoryId) {
                if (!is_int($categoryId) || !isset($categories[$categoryId])) {
                    throw new CatalogException("У товара $id неизвестная категория.");
                }
                $categoryIds[] = $categoryId;
            }
            $result[$id] = new Product(
                $id,
                $this->string($row, 'name', "products[$index]"),
                $price,
                $categoryIds,
                $legalEntityId,
                $this->bool($row, 'is_active', "products[$index]"),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, Category> $categories
     * @return array<int, list<CategoryPromotion>>
     */
    private function promotions(array $data, array $categories): array
    {
        $rows = $this->section($data, 'category_promotions');
        $result = [];
        $seen = [];
        foreach ($rows as $index => $row) {
            $row = $this->object($row, "category_promotions[$index]");
            $id = $this->int($row, 'id', "category_promotions[$index]");
            if (isset($seen[$id])) {
                throw new CatalogException("Дублируется акция категории $id.");
            }
            $seen[$id] = true;
            $categoryId = $this->int($row, 'category_id', "category_promotions[$index]");
            if (!isset($categories[$categoryId])) {
                throw new CatalogException("Акция $id ссылается на неизвестную категорию $categoryId.");
            }
            $percent = $this->percent($row, 'percent', "category_promotions[$index]");
            $startsAt = $this->date($row, 'starts_at', "category_promotions[$index]");
            $endsAt = $this->date($row, 'ends_at', "category_promotions[$index]");
            if ($startsAt > $endsAt) {
                throw new CatalogException("У акции $id дата начала позже даты окончания.");
            }
            $result[$categoryId][] = new CategoryPromotion(
                $id,
                $categoryId,
                $percent,
                $startsAt,
                $endsAt,
                $this->bool($row, 'is_active', "category_promotions[$index]"),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, PromoCode>
     */
    private function promoCodes(array $data): array
    {
        $rows = $this->section($data, 'promo_codes');
        $result = [];
        foreach ($rows as $index => $row) {
            $row = $this->object($row, "promo_codes[$index]");
            $code = $this->string($row, 'code', "promo_codes[$index]");
            $normalized = PromoCode::normalize($code);
            if ($normalized === '') {
                throw new CatalogException("Пустой промокод в promo_codes[$index].");
            }
            if (isset($result[$normalized])) {
                throw new CatalogException("Дублируется промокод $code.");
            }
            $minAmount = $row['min_amount'] ?? null;
            if ($minAmount !== null && !is_int($minAmount)) {
                throw new CatalogException("promo_codes[$index].min_amount должен быть целым числом или null.");
            }
            if (is_int($minAmount) && $minAmount < 0) {
                throw new CatalogException("Отрицательный порог у промокода $code.");
            }
            $startsAt = $this->date($row, 'starts_at', "promo_codes[$index]");
            $endsAt = $this->date($row, 'ends_at', "promo_codes[$index]");
            if ($startsAt > $endsAt) {
                throw new CatalogException("У промокода $code дата начала позже даты окончания.");
            }
            $result[$normalized] = new PromoCode(
                $code,
                $this->percent($row, 'percent', "promo_codes[$index]"),
                $startsAt,
                $endsAt,
                $minAmount,
                $this->bool($row, 'is_active', "promo_codes[$index]"),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     * @return list<GiftOffer>
     */
    private function gifts(array $data): array
    {
        $rows = $this->section($data, 'gifts');
        $result = [];
        $seen = [];
        foreach ($rows as $index => $row) {
            $row = $this->object($row, "gifts[$index]");
            $id = $this->int($row, 'id', "gifts[$index]");
            if (isset($seen[$id])) {
                throw new CatalogException("Дублируется подарок $id.");
            }
            $seen[$id] = true;
            $threshold = $this->int($row, 'threshold', "gifts[$index]");
            if ($threshold < 0) {
                throw new CatalogException("Отрицательный порог у подарка $id.");
            }
            $result[] = new GiftOffer($id, $this->string($row, 'name', "gifts[$index]"), $threshold);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, DeliveryMethod>
     */
    private function delivery(array $data): array
    {
        if (!isset($data['delivery']) || !is_array($data['delivery'])) {
            throw new CatalogException('В каталоге нет секции delivery.');
        }

        $result = [];
        foreach (['standard', 'express'] as $code) {
            if (!isset($data['delivery'][$code]) || !is_array($data['delivery'][$code])) {
                throw new CatalogException("В каталоге нет способа доставки $code.");
            }
            $row = $data['delivery'][$code];
            $price = $this->int($row, 'price', "delivery.$code");
            if ($price < 0) {
                throw new CatalogException("Отрицательная цена доставки $code.");
            }
            $freeFrom = $row['free_from'] ?? null;
            if ($freeFrom !== null && !is_int($freeFrom)) {
                throw new CatalogException("delivery.$code.free_from должен быть целым числом или null.");
            }
            if (is_int($freeFrom) && $freeFrom < 0) {
                throw new CatalogException("Отрицательный порог бесплатной доставки $code.");
            }
            $result[$code] = new DeliveryMethod($code, $price, $freeFrom);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function registeredPercent(array $data): int
    {
        if (!isset($data['registered_customer_discount_percent']) || !is_int($data['registered_customer_discount_percent'])) {
            throw new CatalogException('Не задан registered_customer_discount_percent.');
        }
        $percent = $data['registered_customer_discount_percent'];
        if ($percent < 0 || $percent > 100) {
            throw new CatalogException('Скидка зарегистрированного покупателя должна быть от 0 до 100.');
        }

        return $percent;
    }

    /**
     * @param array<string, mixed> $data
     * @return list<mixed>
     */
    private function section(array $data, string $name): array
    {
        if (!isset($data[$name]) || !is_array($data[$name]) || !array_is_list($data[$name])) {
            throw new CatalogException("В каталоге нет массива $name.");
        }

        return $data[$name];
    }

    /**
     * @return array<string, mixed>
     */
    private function object(mixed $row, string $context): array
    {
        if (!is_array($row) || array_is_list($row)) {
            throw new CatalogException("$context должен быть объектом.");
        }

        return $row;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function int(array $row, string $field, string $context): int
    {
        if (!isset($row[$field]) || !is_int($row[$field])) {
            throw new CatalogException("$context.$field должен быть целым числом.");
        }

        return $row[$field];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function string(array $row, string $field, string $context): string
    {
        if (!isset($row[$field]) || !is_string($row[$field]) || trim($row[$field]) === '') {
            throw new CatalogException("$context.$field должен быть непустой строкой.");
        }

        return $row[$field];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function bool(array $row, string $field, string $context): bool
    {
        if (!isset($row[$field]) || !is_bool($row[$field])) {
            throw new CatalogException("$context.$field должен быть boolean.");
        }

        return $row[$field];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function percent(array $row, string $field, string $context): int
    {
        $percent = $this->int($row, $field, $context);
        if ($percent < 0 || $percent > 100) {
            throw new CatalogException("$context.$field должен быть от 0 до 100.");
        }

        return $percent;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function date(array $row, string $field, string $context): string
    {
        $value = $this->string($row, $field, $context);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('Europe/Moscow'));
        $errors = DateTimeImmutable::getLastErrors();
        $hasErrors = is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
        if ($parsed === false || $hasErrors || $parsed->format('Y-m-d') !== $value) {
            throw new CatalogException("$context.$field должен быть датой ГГГГ-ММ-ДД.");
        }

        return $value;
    }
}
