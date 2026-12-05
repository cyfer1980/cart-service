<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { calculateCart } from './api';
import { findProduct, shelf } from './catalog';
import type { ApiError, CalculationData, CartItemInput, DiscountLine } from './types';

const items = ref<CartItemInput[]>([{ productId: 1, quantity: 2 }]);
const registered = ref(true);
const promoCode = ref('SPORT10');
const delivery = ref<'standard' | 'express'>('standard');
const loading = ref(false);
const result = ref<CalculationData | null>(null);
const error = ref<ApiError | null>(null);

let timer = 0;
let requestSeq = 0;

const promoNotice = computed(() => result.value?.promo?.message ?? null);
const promoFailed = computed(() => (error.value?.code.startsWith('PROMO_') ?? false) || promoNotice.value !== null);

const lines = computed(() =>
    items.value.map((item) => {
        const product = findProduct(item.productId);
        const calculated = result.value?.items.find((row) => row.product_id === item.productId);
        return {
            ...item,
            name: calculated?.name ?? product?.name ?? `Товар ${item.productId}`,
            unitPrice: calculated?.unit_price ?? product?.price ?? 0,
            legalEntity: product?.legalEntity ?? '',
            discounts: calculated?.discounts ?? [],
            finalTotal: calculated?.final_total ?? null,
        };
    }),
);

function rub(value: number): string {
    return `${new Intl.NumberFormat('ru-RU').format(value)} ₽`;
}

function discountText(discount: DiscountLine): string {
    if (discount.type === 'category') {
        return `Акция «${discount.name}» −${discount.percent}% · ${rub(discount.amount)}`;
    }
    if (discount.type === 'registered_customer') {
        return `Покупатель −${discount.percent}% · ${rub(discount.amount)}`;
    }
    return `Промокод ${discount.code} −${discount.percent}% · ${rub(discount.amount)}`;
}

function addProduct(productId: number): void {
    const existing = items.value.find((item) => item.productId === productId);
    if (existing) {
        existing.quantity = Math.min(100, existing.quantity + 1);
    } else {
        items.value.push({ productId, quantity: 1 });
    }
    schedule();
}

function step(productId: number, delta: number): void {
    const item = items.value.find((row) => row.productId === productId);
    if (!item) {
        return;
    }
    item.quantity = Math.min(100, Math.max(1, item.quantity + delta));
    schedule();
}

function onQtyInput(productId: number, event: Event): void {
    const target = event.target;
    if (!(target instanceof HTMLInputElement)) {
        return;
    }
    const item = items.value.find((row) => row.productId === productId);
    if (!item) {
        return;
    }
    const parsed = Number(target.value);
    item.quantity = Number.isFinite(parsed) ? Math.trunc(parsed) : 0;
    schedule();
}

function removeItem(productId: number): void {
    items.value = items.value.filter((item) => item.productId !== productId);
    schedule();
}

function schedule(): void {
    window.clearTimeout(timer);
    if (items.value.length === 0) {
        requestSeq += 1;
        loading.value = false;
        result.value = null;
        error.value = null;
        return;
    }
    loading.value = true;
    timer = window.setTimeout(() => {
        void refresh();
    }, 250);
}

async function refresh(): Promise<void> {
    const seq = ++requestSeq;
    loading.value = true;
    try {
        const response = await calculateCart({
            registered: registered.value,
            items: items.value.map((item) => ({ ...item })),
            promoCode: promoCode.value,
            delivery: delivery.value,
        });
        if (seq !== requestSeq) {
            return;
        }
        if (response.success) {
            result.value = response.data;
            error.value = null;
        } else {
            result.value = null;
            error.value = response.error;
        }
    } catch {
        if (seq !== requestSeq) {
            return;
        }
        result.value = null;
        error.value = {
            code: 'NETWORK',
            message: 'Не удалось связаться с сервисом расчёта',
            details: {},
        };
    } finally {
        if (seq === requestSeq) {
            loading.value = false;
        }
    }
}

watch([registered, promoCode, delivery], schedule);
onMounted(schedule);
</script>

<template>
    <div class="page">
        <header class="top">
            <div class="brand">
                <div class="mark">АТ</div>
                <div>
                    <p class="eyebrow">Спортивное питание и мерч</p>
                    <h1>Корзина</h1>
                </div>
            </div>
            <p class="header-note">Скидки считает только сервис. Здесь — состав заказа и детализация ответа.</p>
        </header>

        <main class="layout">
            <section class="panel shop">
                <h2>Каталог</h2>
                <div class="shelf">
                    <button v-for="product in shelf" :key="product.id" type="button" @click="addProduct(product.id)">
                        <strong>{{ product.name }}</strong>
                        <div class="meta">{{ rub(product.price) }} · {{ product.legalEntity }}</div>
                    </button>
                </div>

                <h2>Состав</h2>
                <p v-if="lines.length === 0" class="empty">Корзина пустая. Добавьте товар из каталога.</p>
                <article v-for="line in lines" :key="line.productId" class="cart-line">
                    <div>
                        <strong class="line-title">{{ line.name }}</strong>
                        <div class="meta">
                            {{ rub(line.unitPrice) }} за шт.
                            <template v-if="line.legalEntity"> · {{ line.legalEntity }}</template>
                            <template v-if="line.finalTotal !== null"> · позиция {{ rub(line.finalTotal) }}</template>
                        </div>
                        <div v-if="line.discounts.length" class="discounts">
                            <span v-for="(discount, index) in line.discounts" :key="index" class="chip">
                                {{ discountText(discount) }}
                            </span>
                        </div>
                    </div>
                    <div class="controls">
                        <button class="step" type="button" @click="step(line.productId, -1)" aria-label="Уменьшить">−</button>
                        <input
                            class="qty"
                            :value="line.quantity"
                            inputmode="numeric"
                            aria-label="Количество"
                            @input="onQtyInput(line.productId, $event)"
                        />
                        <button class="step" type="button" @click="step(line.productId, 1)" aria-label="Увеличить">+</button>
                        <button class="icon-btn" type="button" @click="removeItem(line.productId)" aria-label="Удалить">×</button>
                    </div>
                </article>

                <div class="options">
                    <label class="switch">
                        <span>Зарегистрированный покупатель</span>
                        <input v-model="registered" type="checkbox" />
                    </label>
                    <label class="field">
                        <span class="field-head">
                            <span>Промокод</span>
                            <span v-if="promoNotice" class="field-note">{{ promoNotice }}</span>
                        </span>
                        <input
                            v-model="promoCode"
                            type="text"
                            placeholder="SPORT10, BIG15, NEW5"
                            :class="{ bad: promoFailed }"
                            autocomplete="off"
                        />
                    </label>
                    <div class="delivery" role="radiogroup" aria-label="Доставка">
                        <button
                            type="button"
                            class="delivery-option"
                            :class="{ active: delivery === 'standard' }"
                            @click="delivery = 'standard'"
                        >
                            <strong>Стандарт</strong>
                            <div class="meta">Обычная доставка</div>
                        </button>
                        <button
                            type="button"
                            class="delivery-option"
                            :class="{ active: delivery === 'express' }"
                            @click="delivery = 'express'"
                        >
                            <strong>Экспресс</strong>
                            <div class="meta">Всегда платная</div>
                        </button>
                    </div>
                </div>
            </section>

            <aside class="panel summary">
                <h2>Расчёт</h2>
                <p v-if="loading" class="status">Считаем корзину…</p>
                <p v-else-if="error" class="status error">{{ error.message }}</p>
                <p v-else-if="result" class="status">Расчёт обновлён</p>
                <p v-else class="status">Добавьте товары, чтобы увидеть сумму</p>

                <template v-if="result">
                    <div class="money-row"><span>Товары</span><span>{{ rub(result.summary.original_total) }}</span></div>
                    <div v-if="result.summary.category_discount" class="money-row">
                        <span>Акции категорий</span>
                        <span class="minus">−{{ rub(result.summary.category_discount) }}</span>
                    </div>
                    <div v-if="result.summary.customer_discount" class="money-row">
                        <span>Скидка покупателя</span>
                        <span class="minus">−{{ rub(result.summary.customer_discount) }}</span>
                    </div>
                    <div v-if="result.summary.promo_discount" class="money-row">
                        <span>Промокод</span>
                        <span class="minus">−{{ rub(result.summary.promo_discount) }}</span>
                    </div>
                    <div class="money-row"><span>Товары со скидкой</span><span>{{ rub(result.summary.products_total) }}</span></div>
                    <div class="money-row">
                        <span>Доставка<template v-if="result.summary.delivery.free_delivery">, бесплатно</template></span>
                        <span>{{ rub(result.summary.delivery.final_price) }}</span>
                    </div>
                    <div class="grand">
                        <span>Итого</span>
                        <strong>{{ rub(result.summary.grand_total) }}</strong>
                    </div>

                    <div class="gift">
                        <template v-if="result.summary.gift">
                            <strong>Подарок: {{ result.summary.gift.name }}</strong>
                            <div class="meta">Не увеличивает сумму и не входит в платежи</div>
                        </template>
                        <template v-else>
                            <strong>Подарка пока нет</strong>
                            <div class="meta">Подарок появится здесь, когда сервис его назначит</div>
                        </template>
                    </div>

                    <div class="pays">
                        <h3>Оплата по юрлицам</h3>
                        <div v-for="payment in result.payments" :key="payment.legal_entity_id" class="pay-row">
                            <span>{{ payment.legal_entity_name }}</span>
                            <strong>{{ rub(payment.amount) }}</strong>
                        </div>
                    </div>
                </template>
            </aside>
        </main>
    </div>
</template>
