<?php

namespace App\Services;

use App\Models\MenuCategory;
use Illuminate\Support\Collection;

class MenuCategoryClassifier
{
    /**
     * Definisi grup kata kunci kuliner (ID & EN) + pola nama kategori target (urut prioritas).
     * Satu sumber kebenaran untuk backend PHP dan live auto-sortir frontend JS.
     *
     * @return list<array{key: string, keywords: list<string>, category_patterns: list<string>}>
     */
    public static function rules(): array
    {
        return [
            [
                'key' => 'promo',
                'keywords' => [
                    'promo', 'promosi', 'paket hemat', 'bundling', 'bundle', 'combo',
                    'all you can eat', 'ayce', 'special deal', 'voucher', 'set menu',
                ],
                'category_patterns' => ['promosi', 'promo', 'paket', 'package', 'special', 'spesial', 'combo'],
            ],
            [
                'key' => 'ice_cream',
                'keywords' => [
                    'ice cream', 'es krim', 'gelato', 'sorbet', 'sundae', 'froyo',
                    'frozen yogurt', 'affogato', 'banana split',
                ],
                'category_patterns' => ['ice cream', 'es krim', 'gelato', 'dessert', 'penutup', 'sweet', 'manis'],
            ],
            [
                'key' => 'dessert',
                'keywords' => [
                    'donat', 'donut', 'doughnut', 'cake', 'kue', 'tart', 'brownies', 'brownie',
                    'puding', 'pudding', 'tiramisu', 'cheesecake', 'croissant', 'pastry', 'bakery',
                    'danish', 'muffin', 'cupcake', 'waffle', 'pancake', 'crepes', 'crepe',
                    'macaron', 'eclair', 'cookies', 'cookie', 'pie', 'choux', 'churros',
                    'panna cotta', 'mousse', 'parfait', 'creme brulee', 'klepon', 'onde',
                    'lapis', 'serabi', 'dadar gulung', 'pisang goreng', 'martabak manis',
                    'terang bulan', 'klapertart', 'es campur', 'es teler', 'es cendol',
                    'dawet', 'kolak', 'dessert', 'penutup', 'sweet', 'roti bakar', 'toast manis',
                    'lava cake', 'red velvet', 'black forest', 'opera cake', 'profiterole',
                ],
                'category_patterns' => ['dessert', 'pastry', 'bakery', 'cake', 'kue', 'penutup', 'manis', 'sweet', 'snack', 'cemilan', 'camilan'],
            ],
            [
                'key' => 'beverage',
                'keywords' => [
                    'kopi', 'coffee', 'espresso', 'americano', 'latte', 'cappuccino', 'macchiato',
                    'mocha', 'vietnam drip', 'v60', 'cold brew', 'matcha', 'teh', 'tea',
                    'thai tea', 'lemon tea', 'lychee tea', 'teh tarik', 'jus', 'juice',
                    'smoothie', 'milkshake', 'squash', 'soda', 'cola', 'sprite', 'fanta',
                    'air mineral', 'mineral water', 'sparkling water', 'mocktail', 'cocktail',
                    'mojito', 'beer', 'bir', 'wine', 'wedang', 'jahe', 'bandrek', 'bajigur',
                    'es jeruk', 'jeruk hangat', 'kelapa muda', 'boba', 'bubble tea',
                    'hot chocolate', 'iced chocolate', 'cokelat panas', 'es cokelat',
                    'frappuccino', 'frappe', 'minuman', 'drink', 'beverage', 'infused water',
                    'kombucha', 'lemongrass', 'iced', 'es teh', 'es kopi',
                ],
                'category_patterns' => ['minuman', 'beverage', 'drink', 'coffee', 'kopi', 'tea', 'teh', 'juice', 'jus', 'bar'],
            ],
            [
                'key' => 'appetizer',
                'keywords' => [
                    'salad', 'caesar salad', 'sup', 'soup', 'cream soup', 'dimsum', 'gyoza',
                    'spring roll', 'lumpia', 'risoles', 'kentang goreng', 'french fries',
                    'fries', 'potato wedges', 'wedges', 'nachos', 'onion ring', 'calamari',
                    'bruschetta', 'garlic bread', 'kroket', 'croquette', 'siomay', 'batagor',
                    'pempek', 'tahu crispy', 'tempe mendoan', 'mendoan', 'snack', 'appetizer',
                    'pembuka', 'starter', 'finger food', 'bites', 'cemilan', 'camilan', 'platter',
                ],
                'category_patterns' => ['appetizer', 'starter', 'pembuka', 'snack', 'cemilan', 'camilan', 'salad', 'soup', 'sup', 'makanan', 'food', 'main'],
            ],
            [
                'key' => 'main_food',
                'keywords' => [
                    'nasi', 'rice', 'fried rice', 'mie', 'mi goreng', 'noodle', 'kwetiau', 'bihun',
                    'pasta', 'spaghetti', 'fettuccine', 'carbonara', 'bolognese', 'lasagna',
                    'pizza', 'burger', 'sandwich', 'club sandwich', 'steak', 'tenderloin',
                    'sirloin', 'ribeye', 'wagyu', 'salmon', 'tuna', 'ikan', 'fish', 'udang',
                    'shrimp', 'prawn', 'cumi', 'squid', 'seafood', 'ayam', 'chicken', 'bebek',
                    'duck', 'sapi', 'beef', 'iga', 'ribs', 'buntut', 'oxtail', 'rendang',
                    'rawon', 'soto', 'bakso', 'gudeg', 'sate', 'satay', 'bakmi', 'capcay',
                    'fuyunghai', 'pecel', 'penyet', 'geprek', 'kari', 'curry', 'ramen',
                    'udon', 'sushi', 'bento', 'katsu', 'teriyaki', 'yakiniku', 'grill',
                    'grilled', 'roast', 'roasted', 'main course', 'makanan', 'food', 'goreng', 'bakar',
                ],
                'category_patterns' => ['makanan', 'food', 'main', 'utama', 'hidangan', 'rice', 'nasi', 'pasta', 'noodle', 'grill', 'steak', 'seafood'],
            ],
        ];
    }

    /**
     * Deteksi kategori terbaik dari daftar kategori aktif milik outlet.
     *
     * @param  Collection<int, MenuCategory>  $categories
     */
    public static function classify(string $name, ?string $description, Collection $categories): ?MenuCategory
    {
        if ($categories->isEmpty()) {
            return null;
        }

        $normName = self::normalize($name);
        $normDesc = self::normalize((string) $description);
        if ($normName === '' && $normDesc === '') {
            return null;
        }

        // Prioritas 1: Nama menu menyebut langsung nama kategori yang ada di outlet (yang paling spesifik/panjang duluan)
        $sortedByLen = $categories->sortByDesc(fn (MenuCategory $c) => mb_strlen(self::normalize($c->name)));
        foreach ($sortedByLen as $category) {
            $catNorm = self::normalize($category->name);
            if (mb_strlen($catNorm) >= 3 && self::containsTerm($normName, $catNorm)) {
                return $category;
            }
        }

        // Prioritas 2: Skor berdasarkan kamus kata kunci (nama berbobot 3x, deskripsi 1x)
        $bestCategory = null;
        $bestScore = 0;

        foreach (self::rules() as $rule) {
            $matchedCategory = self::findMatchingCategory($categories, $rule['category_patterns']);
            if (! $matchedCategory) {
                continue;
            }

            $score = 0;
            foreach ($rule['keywords'] as $kw) {
                $term = self::normalize($kw);
                if ($term === '') {
                    continue;
                }
                // Frasa lebih panjang diberi sedikit bonus spesifisitas
                $specBonus = str_contains($term, ' ') ? 2 : 0;
                if (self::containsTerm($normName, $term)) {
                    $score += 3 + $specBonus;
                } elseif ($normDesc !== '' && self::containsTerm($normDesc, $term)) {
                    $score += 1 + ($specBonus > 0 ? 1 : 0);
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestCategory = $matchedCategory;
            }
        }

        return $bestScore > 0 ? $bestCategory : null;
    }

    /**
     * @param  Collection<int, MenuCategory>  $categories
     * @param  list<string>  $patterns
     */
    private static function findMatchingCategory(Collection $categories, array $patterns): ?MenuCategory
    {
        foreach ($patterns as $pattern) {
            $p = self::normalize($pattern);
            foreach ($categories as $category) {
                $c = self::normalize($category->name);
                if ($c === $p || str_contains($c, $p) || (mb_strlen($c) >= 3 && str_contains($p, $c))) {
                    return $category;
                }
            }
        }

        return null;
    }

    private static function normalize(string $text): string
    {
        $lower = mb_strtolower($text);
        $clean = preg_replace('/[^a-z0-9\s]+/u', ' ', $lower) ?? $lower;

        return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
    }

    private static function containsTerm(string $haystack, string $term): bool
    {
        if ($haystack === '' || $term === '') {
            return false;
        }

        return (bool) preg_match('/(?<![a-z0-9])' . preg_quote($term, '/') . '(?![a-z0-9])/u', $haystack);
    }
}
