export interface CartItemInput {
    productId: number;
    quantity: number;
}

export interface DiscountLine {
    type: 'category' | 'registered_customer' | 'promo_code';
    percent: number;
    amount: number;
    name?: string;
    code?: string;
}

export interface CalculatedItem {
    product_id: number;
    name: string;
    quantity: number;
    unit_price: number;
    original_total: number;
    discounts: DiscountLine[];
    final_total: number;
}

export interface GiftInfo {
    id: number;
    name: string;
    price: number;
}

export interface DeliveryInfo {
    type: 'standard' | 'express';
    original_price: number;
    final_price: number;
    free_delivery: boolean;
}

export interface PaymentInfo {
    legal_entity_id: number;
    legal_entity_name: string;
    amount: number;
}

export interface PromoNotice {
    code: string;
    applied: false;
    status: string;
    message: string;
}

export interface CalculationData {
    currency: string;
    timezone: string;
    promo: PromoNotice | null;
    items: CalculatedItem[];
    summary: {
        original_total: number;
        category_discount: number;
        customer_discount: number;
        promo_discount: number;
        total_discount: number;
        products_total: number;
        gift: GiftInfo | null;
        delivery: DeliveryInfo;
        grand_total: number;
    };
    payments: PaymentInfo[];
}

export interface ApiError {
    code: string;
    message: string;
    details: Record<string, unknown>;
}

export interface ApiSuccess {
    success: true;
    data: CalculationData;
}

export interface ApiFailure {
    success: false;
    error: ApiError;
}

export type ApiResponse = ApiSuccess | ApiFailure;
