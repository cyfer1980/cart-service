export interface ShelfProduct {
    id: number;
    name: string;
    price: number;
    legalEntity: string;
}

export const shelf: ShelfProduct[] = [
    { id: 1, name: 'Whey Protein 900 г', price: 3490, legalEntity: 'ООО Спорт' },
    { id: 2, name: 'Креатин 300 г', price: 1590, legalEntity: 'ООО Спорт' },
    { id: 3, name: 'Шейкер 700 мл', price: 490, legalEntity: 'ООО Мерч' },
    { id: 4, name: 'Футболка Sport Edition', price: 1990, legalEntity: 'ООО Мерч' },
    { id: 5, name: 'Энергетический батончик', price: 190, legalEntity: 'ООО Спорт' },
    { id: 6, name: 'Спортивная сумка', price: 2490, legalEntity: 'ООО Мерч' },
];

export function findProduct(id: number): ShelfProduct | undefined {
    return shelf.find((product) => product.id === id);
}
