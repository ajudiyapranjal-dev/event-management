<?php
require_once 'auth.php';

// Check if uploads directory exists
$uploads_dir = 'uploads';
$events_dir = 'uploads/events';
$categories_dir = 'uploads/categories';
$profiles_dir = 'uploads/profiles';

echo "<h2>Image Upload Directory Check</h2>";
echo "<p>Uploads directory exists: " . (is_dir($uploads_dir) ? 'Yes' : 'No') . "</p>";
echo "<p>Events directory exists: " . (is_dir($events_dir) ? 'Yes' : 'No') . "</p>";
echo "<p>Categories directory exists: " . (is_dir($categories_dir) ? 'Yes' : 'No') . "</p>";
echo "<p>Profiles directory exists: " . (is_dir($profiles_dir) ? 'Yes' : 'No') . "</p>";

// Check if there are any event images in the database
$events_with_images = fetch_all("SELECT id, title, image FROM events WHERE image IS NOT NULL AND image != '' LIMIT 5");

echo "<h3>Events with Images:</h3>";
if (count($events_with_images) > 0) {
    foreach ($events_with_images as $event) {
        $image_path = $event['image'];
        $full_path = $_SERVER['DOCUMENT_ROOT'] . '/' . $image_path;
        $file_exists = file_exists($image_path);
        
        echo "<p>Event: " . htmlspecialchars($event['title']) . "<br>";
        echo "Image path: " . $image_path . "<br>";
        echo "File exists: " . ($file_exists ? 'Yes' : 'No') . "<br>";
        if ($file_exists) {
            echo "File size: " . filesize($image_path) . " bytes<br>";
        }
        echo "<img src='$image_path' alt='Event Image' style='max-width:200px;max-height:150px;'><br><br>";
    }
} else {
    echo "<p>No events with images found in database.</p>";
}

// Check if there are any user profile images in the database
$users_with_images = fetch_all("SELECT id, full_name, profile_image FROM users WHERE profile_image IS NOT NULL AND profile_image != '' LIMIT 5");

echo "<h3>Users with Profile Images:</h3>";
if (count($users_with_images) > 0) {
    foreach ($users_with_images as $user) {
        $image_path = $user['profile_image'];
        $file_exists = file_exists($image_path);
        
        echo "<p>User: " . htmlspecialchars($user['full_name']) . "<br>";
        echo "Image path: " . $image_path . "<br>";
        echo "File exists: " . ($file_exists ? 'Yes' : 'No') . "<br>";
        if ($file_exists) {
            echo "File size: " . filesize($image_path) . " bytes<br>";
        }
        echo "<img src='$image_path' alt='Profile Image' style='max-width:100px;max-height:100px;'><br><br>";
    }
} else {
    echo "<p>No users with profile images found in database.</p>";
}
?>