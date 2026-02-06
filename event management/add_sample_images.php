<?php
require_once 'auth.php';

// Add sample images to events that don't have images
$events_without_images = fetch_all("SELECT id FROM events WHERE image IS NULL OR image = ''");

$sample_event_images = [
    'uploads/events/concert.jpg',
    'uploads/events/workshop.jpg',
    'uploads/events/conference.jpg',
    'uploads/events/sports.jpg',
    'uploads/events/art.jpg'
];

$image_counter = 0;
foreach ($events_without_images as $event) {
    $sample_image = $sample_event_images[$image_counter % count($sample_event_images)];
    $query = "UPDATE events SET image = ? WHERE id = ?";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("si", $sample_image, $event['id']);
    $stmt->execute();
    $image_counter++;
    
    echo "Added sample image to event ID: " . $event['id'] . "<br>";
}

// Add sample images to categories that don't have images
$categories_without_images = fetch_all("SELECT id FROM categories WHERE image IS NULL OR image = ''");

$sample_category_images = [
    'uploads/categories/concerts.jpg',
    'uploads/categories/workshops.jpg',
    'uploads/categories/conferences.jpg',
    'uploads/categories/sports.jpg',
    'uploads/categories/art.jpg'
];

$image_counter = 0;
foreach ($categories_without_images as $category) {
    $sample_image = $sample_category_images[$image_counter % count($sample_category_images)];
    $query = "UPDATE categories SET image = ? WHERE id = ?";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("si", $sample_image, $category['id']);
    $stmt->execute();
    $image_counter++;
    
    echo "Added sample image to category ID: " . $category['id'] . "<br>";
}

echo "Sample images added to database. Note: These are just sample paths. You'll need to create actual image files at these paths or upload real images through the admin panel.";
?>