<?php
/**
 * Insert Default Categories
 * Mugarura Steel E-Commerce
 * Run this once to insert default categories
 */

require_once '../../config/config.php';
require_once '../../config/database.php';

// For security, you might want to add: requireAdmin();

try {
    $conn = getDBConnection();
    
    // Start transaction
    $conn->begin_transaction();
    
    // Insert Parent Categories
    $parentCategories = [
        ['Steel & Metals', 'steel-metals', 'Quality steel and metal products for construction and engineering', 1],
        ['Construction Materials', 'construction-materials', 'Essential construction materials and supplies', 2],
        ['Engineering Tools', 'engineering-tools', 'Professional engineering tools and equipment', 3],
        ['Hardware & Fasteners', 'hardware-fasteners', 'Hardware, fasteners, and connection components', 4]
    ];
    
    $parentIds = [];
    $parentStmt = $conn->prepare("INSERT INTO categories (name, slug, description, status, sort_order) 
                                   VALUES (?, ?, ?, 'active', ?)
                                   ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description)");
    
    foreach ($parentCategories as $cat) {
        $parentStmt->bind_param("sssi", $cat[0], $cat[1], $cat[2], $cat[3]);
        $parentStmt->execute();
        $parentIds[$cat[1]] = $conn->insert_id ?: $conn->query("SELECT id FROM categories WHERE slug = '{$cat[1]}'")->fetch_assoc()['id'];
    }
    $parentStmt->close();
    
    // Insert Subcategories
    $subcategories = [
        // Steel & Metals
        ['🏗️ Structural Steel', 'structural-steel', 'Structural steel products for construction', 'steel-metals', 1],
        ['⚙️ Stainless Steel', 'stainless-steel', 'Stainless steel products and materials', 'steel-metals', 2],
        ['🔩 Carbon Steel', 'carbon-steel', 'Carbon steel products and materials', 'steel-metals', 3],
        ['📐 Steel Sheets & Plates', 'steel-sheets-plates', 'Steel sheets and plates for various applications', 'steel-metals', 4],
        
        // Construction Materials
        ['🔲 Rebar & Reinforcement', 'rebar-reinforcement', 'Rebar and reinforcement materials', 'construction-materials', 1],
        ['📊 Beams & Columns', 'beams-columns', 'Steel beams and columns for structural support', 'construction-materials', 2],
        ['🔧 Steel Pipes & Tubes', 'steel-pipes-tubes', 'Steel pipes and tubes for various applications', 'construction-materials', 3],
        ['📏 Wire Mesh & Fencing', 'wire-mesh-fencing', 'Wire mesh and fencing materials', 'construction-materials', 4],
        
        // Engineering Tools
        ['🔥 Welding Equipment', 'welding-equipment', 'Professional welding tools and equipment', 'engineering-tools', 1],
        ['✂️ Cutting Tools', 'cutting-tools', 'Cutting tools for metal and steel', 'engineering-tools', 2],
        ['📐 Measuring Tools', 'measuring-tools', 'Precision measuring tools and instruments', 'engineering-tools', 3],
        ['⚙️ Machinery & Equipment', 'machinery-equipment', 'Heavy machinery and engineering equipment', 'engineering-tools', 4],
        
        // Hardware & Fasteners
        ['🔩 Bolts, Nuts & Washers', 'bolts-nuts-washers', 'Bolts, nuts, and washers in various sizes', 'hardware-fasteners', 1],
        ['🔨 Screws & Anchors', 'screws-anchors', 'Screws and anchor systems', 'hardware-fasteners', 2],
        ['📎 Brackets & Joints', 'brackets-joints', 'Brackets and joint components', 'hardware-fasteners', 3],
        ['⛓️ Chains & Cables', 'chains-cables', 'Chains and cables for various applications', 'hardware-fasteners', 4]
    ];
    
    $subStmt = $conn->prepare("INSERT INTO categories (name, slug, description, parent_id, status, sort_order) 
                                VALUES (?, ?, ?, ?, 'active', ?)
                                ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description), parent_id=VALUES(parent_id)");
    
    foreach ($subcategories as $sub) {
        $parentId = $parentIds[$sub[3]];
        $subStmt->bind_param("sssii", $sub[0], $sub[1], $sub[2], $parentId, $sub[4]);
        $subStmt->execute();
    }
    $subStmt->close();
    
    // Commit transaction
    $conn->commit();
    
    // Get count
    $countResult = $conn->query("SELECT COUNT(*) as total FROM categories WHERE status = 'active'");
    $total = $countResult->fetch_assoc()['total'];
    
    $conn->close();
    
    sendJSONResponse([
        'success' => true,
        'message' => 'Default categories inserted successfully!',
        'total_categories' => $total
    ]);
    
} catch (Exception $e) {
    if ($conn) {
        $conn->rollback();
        $conn->close();
    }
    
    sendJSONResponse([
        'success' => false,
        'message' => 'Failed to insert categories: ' . $e->getMessage()
    ], 500);
}

