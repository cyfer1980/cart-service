import type { ApiResponse, CartItemInput } from './types';

export interface CalculatePayload {
    registered: boolean;
    items: CartItemInput[];
    promoCode: string;
    delivery: 'standard' | 'express';
}

export async function calculateCart(payload: CalculatePayload): Promise<ApiResponse> {
    const response = await fetch('/api/v1/cart/calculate', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            customer: { registered: payload.registered },
            items: payload.items.map((item) => ({
                product_id: item.productId,
                quantity: item.quantity,
            })),
            promo_code: payload.promoCode.trim() === '' ? null : payload.promoCode,
            delivery: payload.delivery,
        }),
    });

    const body: unknown = await response.json();
    if (!isApiResponse(body)) {
        throw new Error('Сервис вернул неожиданный ответ');
    }

    return body;
}

function isApiResponse(value: unknown): value is ApiResponse {
    if (typeof value !== 'object' || value === null || !('success' in value)) {
        return false;
    }
    return typeof (value as { success: unknown }).success === 'boolean';
}
