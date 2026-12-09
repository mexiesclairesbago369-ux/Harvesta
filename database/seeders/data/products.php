<?php

declare(strict_types=1);

// category, sku, name, brand, unit, unit_size, selling price, margin %, reorder level, supplier index
return [
    // Fertilizers
    ['Fertilizers', 'FE-001', 'Urea 46-0-0', 'Bukid Gold', 'sack', '50 kg', 1400, 13, 30, 0],
    ['Fertilizers', 'FE-002', 'Urea 46-0-0', 'GreenField', 'sack', '50 kg', 1380, 14, 20, 5],
    ['Fertilizers', 'FE-003', 'Complete 14-14-14', 'Bukid Gold', 'sack', '50 kg', 1650, 14, 25, 0],
    ['Fertilizers', 'FE-004', 'Complete 14-14-14', 'AgriPlus', 'sack', '50 kg', 1600, 15, 15, 5],
    ['Fertilizers', 'FE-005', 'Ammonium Sulfate 21-0-0', 'GreenField', 'sack', '50 kg', 980, 15, 20, 5],
    ['Fertilizers', 'FE-006', 'Muriate of Potash 0-0-60', 'Bukid Gold', 'sack', '50 kg', 1550, 13, 15, 0],
    ['Fertilizers', 'FE-007', 'Ammophos 16-20-0', 'AgriPlus', 'sack', '50 kg', 1500, 14, 15, 5],
    ['Fertilizers', 'FE-008', 'Organic Fertilizer', 'Tanim Pro', 'sack', '25 kg', 450, 25, 20, 0],
    ['Fertilizers', 'FE-009', 'Vermicompost', 'Tanim Pro', 'sack', '25 kg', 380, 28, 10, 0],
    ['Fertilizers', 'FE-010', 'Foliar Fertilizer', 'Tanim Pro', 'bottle', '1 L', 420, 25, 15, 5],
    ['Fertilizers', 'FE-011', 'Foliar Fertilizer', 'Tanim Pro', 'bottle', '500 mL', 240, 27, 15, 5],
    ['Fertilizers', 'FE-012', 'Urea 46-0-0, per kilo', 'Bukid Gold', 'kg', '1 kg', 32, 18, 150, 0],
    ['Fertilizers', 'FE-013', 'Complete 14-14-14, per kilo', 'Bukid Gold', 'kg', '1 kg', 36, 18, 120, 0],
    ['Fertilizers', 'FE-014', 'Humic Acid Soil Conditioner', 'GreenField', 'bottle', '1 L', 360, 24, 8, 5],

    // Seeds
    ['Seeds', 'SD-001', 'Hybrid Rice Seed', 'Palay King', 'bag', '20 kg', 2800, 12, 20, 3],
    ['Seeds', 'SD-002', 'Hybrid Rice Seed', 'FarmWise', 'bag', '20 kg', 2650, 13, 12, 3],
    ['Seeds', 'SD-003', 'Certified Inbred Rice Seed', 'Palay King', 'bag', '40 kg', 1950, 14, 20, 3],
    ['Seeds', 'SD-004', 'Certified Inbred Rice Seed', 'FarmWise', 'bag', '20 kg', 1050, 15, 15, 3],
    ['Seeds', 'SD-005', 'Yellow Corn Hybrid Seed', 'Tanim Pro', 'bag', '18 kg', 4200, 12, 10, 3],
    ['Seeds', 'SD-006', 'Glutinous White Corn Seed', 'Tanim Pro', 'pack', '1 kg', 320, 22, 12, 3],
    ['Seeds', 'SD-007', 'Ampalaya Seed', 'Tanim Pro', 'pack', '20 g', 120, 30, 20, 3],
    ['Seeds', 'SD-008', 'Sitaw Seed', 'Tanim Pro', 'pack', '50 g', 85, 30, 20, 3],
    ['Seeds', 'SD-009', 'Talong Seed', 'Tanim Pro', 'pack', '10 g', 150, 28, 20, 3],
    ['Seeds', 'SD-010', 'Kamatis Seed', 'Tanim Pro', 'pack', '10 g', 180, 28, 20, 3],
    ['Seeds', 'SD-011', 'Pechay Seed', 'FarmWise', 'pack', '25 g', 45, 30, 30, 3],
    ['Seeds', 'SD-012', 'Okra Seed', 'FarmWise', 'pack', '50 g', 60, 30, 20, 3],
    ['Seeds', 'SD-013', 'Kalabasa Seed', 'FarmWise', 'pack', '25 g', 70, 30, 15, 3],
    ['Seeds', 'SD-014', 'Mungbean Seed', 'Palay King', 'pack', '1 kg', 150, 20, 10, 3],

    // Agrochemicals
    ['Agrochemicals', 'AG-001', 'Glyphosate 41% SL Herbicide', 'GreenField', 'bottle', '1 L', 360, 20, 20, 2],
    ['Agrochemicals', 'AG-002', 'Glyphosate 41% SL Herbicide', 'GreenField', 'bottle', '500 mL', 195, 22, 20, 2],
    ['Agrochemicals', 'AG-003', 'Butachlor 60 EC Herbicide', 'AgriPlus', 'bottle', '1 L', 420, 18, 15, 2],
    ['Agrochemicals', 'AG-004', '2,4-D Amine Herbicide', 'AgriPlus', 'bottle', '1 L', 310, 20, 12, 2],
    ['Agrochemicals', 'AG-005', 'Cypermethrin 5 EC Insecticide', 'Bukid Gold', 'bottle', '500 mL', 285, 22, 15, 2],
    ['Agrochemicals', 'AG-006', 'Lambda-cyhalothrin Insecticide', 'Bukid Gold', 'bottle', '250 mL', 330, 22, 12, 2],
    ['Agrochemicals', 'AG-007', 'Imidacloprid Insecticide', 'GreenField', 'bottle', '250 mL', 365, 20, 10, 2],
    ['Agrochemicals', 'AG-008', 'Emamectin Benzoate Insecticide', 'FarmWise', 'bottle', '100 mL', 410, 24, 10, 2],
    ['Agrochemicals', 'AG-009', 'Mancozeb 80 WP Fungicide', 'AgriPlus', 'pack', '1 kg', 320, 20, 15, 2],
    ['Agrochemicals', 'AG-010', 'Copper Hydroxide Fungicide', 'GreenField', 'pack', '500 g', 275, 22, 10, 2],
    ['Agrochemicals', 'AG-011', 'Azoxystrobin + Difenoconazole Fungicide', 'FarmWise', 'bottle', '250 mL', 780, 15, 8, 2],
    ['Agrochemicals', 'AG-012', 'Metaldehyde Molluscicide (Kuhol)', 'Bukid Gold', 'pack', '1 kg', 290, 20, 15, 2],
    ['Agrochemicals', 'AG-013', 'Glyphosate Herbicide, refill per liter', 'GreenField', 'liter', '1 L', 340, 18, 25, 2],

    // Animal Feeds
    ['Animal Feeds', 'AF-001', 'Hog Starter Feed', 'FarmWise', 'sack', '25 kg', 1280, 12, 15, 1],
    ['Animal Feeds', 'AF-002', 'Hog Grower Feed', 'FarmWise', 'sack', '50 kg', 1700, 12, 20, 1],
    ['Animal Feeds', 'AF-003', 'Hog Finisher Feed', 'FarmWise', 'sack', '50 kg', 1650, 12, 20, 1],
    ['Animal Feeds', 'AF-004', 'Broiler Starter Feed', 'AgriPlus', 'sack', '50 kg', 2050, 11, 12, 1],
    ['Animal Feeds', 'AF-005', 'Broiler Finisher Feed', 'AgriPlus', 'sack', '50 kg', 1980, 11, 12, 1],
    ['Animal Feeds', 'AF-006', 'Layer Mash Feed', 'AgriPlus', 'sack', '50 kg', 1750, 12, 15, 1],
    ['Animal Feeds', 'AF-007', 'Gamefowl Maintenance Feed', 'Bukid Gold', 'sack', '25 kg', 1150, 15, 12, 6],
    ['Animal Feeds', 'AF-008', 'Tilapia Pellets', 'GreenField', 'sack', '25 kg', 1050, 13, 12, 6],
    ['Animal Feeds', 'AF-009', 'Tilapia Pellets', 'GreenField', 'sack', '50 kg', 2000, 12, 10, 6],
    ['Animal Feeds', 'AF-010', 'Cattle Concentrate Feed', 'FarmWise', 'sack', '25 kg', 780, 16, 8, 6],
    ['Animal Feeds', 'AF-011', 'Chick Booster Feed', 'AgriPlus', 'bag', '10 kg', 640, 15, 12, 1],

    // Tools & Equipment
    ['Tools & Equipment', 'TE-001', 'Knapsack Sprayer', 'FarmWise', 'piece', '16 L', 1850, 25, 6, 4],
    ['Tools & Equipment', 'TE-002', 'Bolo', 'Bukid Gold', 'piece', '14 in', 280, 28, 10, 4],
    ['Tools & Equipment', 'TE-003', 'Hoe (Asarol)', 'Bukid Gold', 'piece', 'Standard', 340, 27, 8, 4],
    ['Tools & Equipment', 'TE-004', 'Shovel', 'Bukid Gold', 'piece', 'Round point', 420, 26, 8, 4],
    ['Tools & Equipment', 'TE-005', 'Rubber Boots', 'GreenField', 'piece', 'Size 9', 380, 25, 8, 4],
    ['Tools & Equipment', 'TE-006', 'Rubber Boots', 'GreenField', 'piece', 'Size 10', 380, 25, 8, 4],
    ['Tools & Equipment', 'TE-007', 'Garden Hose', 'AgriPlus', 'piece', '1/2 in x 20 m', 750, 24, 5, 7],
    ['Tools & Equipment', 'TE-008', 'Seedling Tray', 'Tanim Pro', 'piece', '128 cells', 45, 30, 40, 7],
    ['Tools & Equipment', 'TE-009', 'Tarpaulin (Palay Drying)', 'FarmWise', 'piece', '4 x 6 m', 1350, 22, 6, 7],
    ['Tools & Equipment', 'TE-010', 'Hand Sprayer', 'FarmWise', 'piece', '1 L', 120, 28, 12, 4],
    ['Tools & Equipment', 'TE-011', 'Sickle (Karit)', 'Bukid Gold', 'piece', '10 in', 150, 28, 10, 4],
    ['Tools & Equipment', 'TE-012', 'Garden Rake', 'Bukid Gold', 'piece', '14 teeth', 260, 27, 6, 4],
    ['Tools & Equipment', 'TE-013', 'Wheelbarrow', 'FarmWise', 'piece', 'Steel, 65 L', 3200, 18, 3, 7],
    ['Tools & Equipment', 'TE-014', 'Work Gloves', 'GreenField', 'pack', '1 pair', 85, 30, 20, 7],
];
