<?php
require_once 'auth.php';

echo "<h2>Checking Image Paths in Database</h2>";

// Check events table
echo "<h3>Events Table:</h3>";
$events = fetch_all("SELECT id, title, image FROM events");
if (count($events) > 0) {
    foreach ($events as $event) {
        echo "ID: " . $event['id'] . " | Title: " . $event['title'] . " | Image: " . ($event['image'] ? $event['image'] : 'NULL') . "<br>";
        if ($event['image']) {
            $image_exists = file_exists($event['image']) ? "EXISTS" : "NOT FOUND";
            echo "&nbsp;&nbsp;&nbsp;&nbsp;File check: " . $image_exists . " (" . $event['image'] . ")<br>";
        }
    }
} else {
    echo "No events found in database.<br>";
}

echo "<br><h3>Categories Table:</h3>";
$categories = fetch_all("SELECT id, name, image FROM categories");
if (count($categories) > 0) {
    foreach ($categories as $category) {
        echo "ID: " . $category['id'] . " | Name: " . $category['name'] . " | Image: " . ($category['image'] ? $category['image'] : 'NULL') . "<br>";
        if ($category['image']) {
            $image_exists = file_exists($category['image']) ? "EXISTS" : "NOT FOUND";
            echo "&nbsp;&nbsp;&nbsp;&nbsp;File check: " . $image_exists . " (" . $category['image'] . ")<br>";
        }
    }
} else {
    echo "No categories found in database.<br>";
}

echo "<br><h3>Upload Directories:</h3>";
echo "Events uploads directory exists: " . (is_dir('uploads/events') ? 'YES' : 'NO') . "<br>";
echo "Categories uploads directory exists: " . (is_dir('uploads/categories') ? 'YES' : 'NO') . "<br>";

if (is_dir('uploads/events')) {
    echo "Events directory contents:<br>";
    $event_files = scandir('uploads/events');
    foreach ($event_files as $file) {
        if ($file !== '.' && $file !== '..') {
            echo "&nbsp;&nbsp;&nbsp;&nbsp;" . $file . "<br>";
        }
    }
}

if (is_dir('uploads/categories')) {
    echo "Categories directory contents:<br>";
    $category_files = scandir('uploads/categories');
    foreach ($category_files as $file) {
        if ($file !== '.' && $file !== '..') {
            echo "&nbsp;&nbsp;&nbsp;&nbsp;" . $file . "<br>";
        }
    }
}
?>