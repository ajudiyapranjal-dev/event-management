<?php
// Create placeholder images for events
$event_images = ['concert.jpg', 'workshop.jpg', 'conference.jpg', 'sports.jpg', 'art.jpg'];
foreach ($event_images as $img) {
    $image = imagecreate(400, 300);
    $bg_color = imagecolorallocate($image, 200, 200, 200); // Light gray background
    $text_color = imagecolorallocate($image, 50, 50, 50); // Dark gray text
    
    $text = "Event: " . ucfirst(pathinfo($img, PATHINFO_FILENAME));
    $font_size = 3;
    $text_width = imagefontwidth($font_size) * strlen($text);
    $x = (imagesx($image) - $text_width) / 2;
    $y = (imagesy($image) - imagefontheight($font_size)) / 2;
    
    imagestring($image, $font_size, $x, $y, $text, $text_color);
    
    imagejpeg($image, "uploads/events/{$img}");
    imagedestroy($image);
    
    echo "Created: uploads/events/{$img}<br>";
}

// Create placeholder images for categories
$category_images = ['concerts.jpg', 'workshops.jpg', 'conferences.jpg', 'sports.jpg', 'art.jpg'];
foreach ($category_images as $img) {
    $image = imagecreate(200, 150);
    $bg_color = imagecolorallocate($image, 180, 200, 220); // Light blue background
    $text_color = imagecolorallocate($image, 30, 30, 100); // Dark blue text
    
    $text = "Cat: " . ucfirst(pathinfo($img, PATHINFO_FILENAME));
    $font_size = 2;
    $text_width = imagefontwidth($font_size) * strlen($text);
    $x = (imagesx($image) - $text_width) / 2;
    $y = (imagesy($image) - imagefontheight($font_size)) / 2;
    
    imagestring($image, $font_size, $x, $y, $text, $text_color);
    
    imagejpeg($image, "uploads/categories/{$img}");
    imagedestroy($image);
    
    echo "Created: uploads/categories/{$img}<br>";
}

echo "Placeholder images created successfully!";
?>