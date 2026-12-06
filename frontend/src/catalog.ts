export type ProductIcon = 'whey' | 'creatine' | 'shaker' | 'tee' | 'bar' | 'bag';

export interface ShelfProduct {
    id: number;
    name: string;
    price: number;
    legalEntity: string;
    image: string;
    icon: ProductIcon;
}

export const shelf: ShelfProduct[] = [
    { id: 1, name: 'Whey Protein 900 г', price: 3490, legalEntity: 'ООО Спорт', image: '/media/product-whey.jpg', icon: 'whey' },
    { id: 2, name: 'Креатин 300 г', price: 1590, legalEntity: 'ООО Спорт', image: '/media/product-creatine.jpg', icon: 'creatine' },
    { id: 3, name: 'Шейкер 700 мл', price: 490, legalEntity: 'ООО Мерч', image: '/media/product-shaker.jpg', icon: 'shaker' },
    { id: 4, name: 'Футболка Sport Edition', price: 1990, legalEntity: 'ООО Мерч', image: '/media/product-tee.jpg', icon: 'tee' },
    { id: 5, name: 'Энергетический батончик', price: 190, legalEntity: 'ООО Спорт', image: '/media/product-bar.jpg', icon: 'bar' },
    { id: 6, name: 'Спортивная сумка', price: 2490, legalEntity: 'ООО Мерч', image: '/media/product-bag.jpg', icon: 'bag' },
];

export function findProduct(id: number): ShelfProduct | undefined {
    return shelf.find((product) => product.id === id);
}
