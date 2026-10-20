<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Equipment categories. The first group covers the accessories in the "Stock items issued"
     * spreadsheet; the rest are the larger equipment the system will also track.
     */
    public const CATEGORIES = [
        ['code' => 'HDS', 'name' => 'Headsets & Headphones', 'description' => 'Headsets and headphones, e.g. Logitech H390, Jabra.'],
        ['code' => 'MSE', 'name' => 'Mice', 'description' => 'Wired and wireless mice.'],
        ['code' => 'KBD', 'name' => 'Keyboards', 'description' => 'Keyboards and numeric keypads.'],
        ['code' => 'KMS', 'name' => 'Keyboard & Mouse Sets', 'description' => 'Keyboard and mouse combos, e.g. Logitech MK120, MK270R.'],
        ['code' => 'BAG', 'name' => 'Laptop Bags', 'description' => 'Laptop bags and backpacks.'],
        ['code' => 'PWR', 'name' => 'Chargers & Power', 'description' => 'Laptop chargers and UPS units.'],
        ['code' => 'CBL', 'name' => 'Cables & Adapters', 'description' => 'HDMI and network cables, USB-C adapters and hubs.'],
        ['code' => 'ACC', 'name' => 'Desk Accessories', 'description' => 'Laptop stands, mouse pads and desk mats.'],
        ['code' => 'AV', 'name' => 'Audio Visual', 'description' => 'Webcams, microphones, speakers, projectors and gimbals.'],
        ['code' => 'MON', 'name' => 'Monitors & Screens', 'description' => 'External and portable displays.'],
        ['code' => 'NET', 'name' => 'Network Equipment', 'description' => 'Switches, routers, access points and firewalls.'],
        ['code' => 'PRN', 'name' => 'Printers & Scanners', 'description' => 'Printers, label printers and scanners.'],
        ['code' => 'LAP', 'name' => 'Laptops', 'description' => 'Portable computers issued to staff.'],
        ['code' => 'DSK', 'name' => 'Desktops & PCs', 'description' => 'Desktop workstations and small form factor PCs.'],
        ['code' => 'PHN', 'name' => 'Mobile Phones', 'description' => 'Company-issued smartphones.'],
        ['code' => 'SIM', 'name' => 'SIM Cards', 'description' => 'Voice and data SIM cards.'],
        ['code' => 'TAB', 'name' => 'Tablets', 'description' => 'Tablets, including rugged tablets.'],
        ['code' => 'OTH', 'name' => 'Other Equipment', 'description' => 'Anything that does not fit another category.'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            Category::query()->updateOrCreate(['code' => $category['code']], $category);
        }
    }
}
