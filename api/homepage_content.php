<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
$editor = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' || ($_GET['view'] ?? '') === 'editor';
require_once dirname(__DIR__) . ($editor ? '/config/admin.php' : '/config/session.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function hpJson(int $status, array $data): never { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function hpHomepageImageDefaults(): array {
  return [
    'home_hero_image'=>'images/banner/home-hero.jpg',
    'index_hero_image'=>'images/banner/home-hero.jpg',
    'services_hero_image'=>'images/services.jpg',
    'contact_hero_image'=>'images/contact_us.jpg',
    'booking_hero_image'=>'images/book_now.jpg',
    'about_image'=>app_site_logo_path(),
    'story_image'=>'images/bride_and_groom_outdoors.jpg',
    'mission_image'=>'images/decoration_styling.jpg',
    'vision_image'=>'images/beachside_bliss1.jpg',
    'inspiration_image_1'=>'images/beach_bless_wedding.jpg',
    'inspiration_image_2'=>'images/royal_ballroom.jpg',
    'inspiration_image_3'=>'images/garden_ceremony_gown.jpg',
    'inspiration_image_4'=>'images/garden_estate.jpg',
    'inspiration_image_5'=>'images/decoration_styling.jpg',
    'inspiration_image_6'=>'images/bride_and_groom_outdoors.jpg',
    'inspiration_image_7'=>'images/beachside_bliss1.jpg',
    'inspiration_image_8'=>'images/nuptials.jpg',
    'experience_image'=>'images/nuptials1.jpg',
    'isla_image_1'=>'images/garden_estate1.jpg',
    'isla_image_2'=>'images/premium_buffet1.jpg',
    'isla_image_3'=>'images/on_the_day_coordination1.jpg',
    'promise_image'=>'images/bride_and_groom_outdoors.jpg',
  ];
}
try {
  $pdo = islaDatabase();
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $settings=[
      'site_name'=>app_site_name(),
      'login_customer_eyebrow'=>'WEDDING CONCIERGE',
      'login_customer_title'=>'Your Dream Wedding,',
      'login_customer_title_accent'=>'Our Passion.',
      'login_customer_description'=>'Create beautiful memories with a celebration designed just for you. Discover your dream island wedding with Isla De Amor.',
      'login_customer_quote'=>'The beginning of forever starts with a beautiful dream.',
      'login_customer_location'=>'Siargao Island, Philippines',
      'login_customer_footer'=>'Made for your forever',
      'login_admin_eyebrow'=>'THE ART OF CELEBRATION',
      'login_admin_title'=>'Every Love Story',
      'login_admin_title_accent'=>'Deserves a Beautiful Beginning.',
      'login_admin_description'=>'Manage meaningful moments, create unforgettable celebrations, and bring every dream wedding to life.',
      'login_admin_quote'=>'Where timeless elegance meets island romance.',
      'login_admin_location'=>'SIARGAO ISLAND, PHILIPPINES',
      'booking_theme_title'=>'Choose Your Wedding Theme',
      'booking_theme_options'=>"Garden Romance\nTropical Beach\nRoyal Luxury\nModern Elegant",
      'freebies_title'=>'Exclusive Wedding Freebies',
      'freebies_description'=>'Beautiful complimentary surprises for your special celebration.',
      'freebies_items'=>"Free Wedding Cake\nBridal Car Service\nFloral Entrance Styling\nFirst Dance Music\nWedding Photo Prints\nRomantic Welcome Setup",
      'inspiration_eyebrow'=>'CURATED ISLAND INSPIRATION',
      'inspiration_description'=>'Discover beautiful wedding inspirations, unforgettable moments, and timeless celebrations at Isla De Amor.',
      'inspiration_title'=>'A Love Story',
      'inspiration_title_accent'=>'in Every Detail',
      'experience_eyebrow'=>'MORE THAN A WEDDING',
      'experience_label'=>'01 / THE EXPERIENCE',
      'experience_title'=>'Every love story deserves a',
      'experience_title_accent'=>'beautiful setting.',
      'experience_description'=>'At Isla De Amor, we believe a wedding is more than a single day. It is a collection of meaningful moments, thoughtful details, and memories that stay with you forever.',
      'isla_eyebrow'=>'THE ISLA EXPERIENCE',
      'isla_title'=>'Thoughtfully Curated.',
      'isla_title_accent'=>'Beautifully Celebrated.',
      'isla_description'=>'Everything you need to create a celebration that feels uniquely yours.',
      'promise_eyebrow'=>'OUR PROMISE TO YOU',
      'promise_title'=>'Your vision.',
      'promise_title_accent'=>'Our passion.',
      'promise_title_final'=>'One unforgettable day.',
      'promise_description'=>'From the first inspiration to the final celebration, every detail deserves care. Our goal is to make your wedding journey beautiful, seamless, and memorable.',
      'site_logo_path'=>'images/logo/logo.png',
      'freebies_eyebrow'=>'A LITTLE SOMETHING EXTRA',
      'featured_eyebrow'=>'CURATED WITH LOVE',
      'featured_title'=>'Beautiful Moments Begin Here',
      'featured_description'=>'Our featured services, handpicked by the Isla De Amor team.',
      'contact_eyebrow'=>'GET IN TOUCH',
      'contact_title'=>'Contact Information',
      'contact_description'=>'Reach out to our team. We are here to make your wedding planning experience seamless and memorable.',
      'contact_location_line1'=>'General Luna',
      'contact_location_line2'=>'Siargao Island, Surigao del Norte',
      'contact_location_line3'=>'Philippines',
      'contact_phone_1'=>'+63 912 345 6789',
      'contact_phone_2'=>'+63 998 765 4321',
      'contact_email_1'=>'info@IslaDeAmor.com',
      'contact_email_2'=>'bookings@IslaDeAmor.com',
      'contact_hours_weekdays'=>'Monday - Friday: 9:00 AM - 6:00 PM',
      'contact_hours_saturday'=>'Saturday: 10:00 AM - 4:00 PM',
      'contact_hours_sunday'=>'Sunday: Closed',
      'contact_social_title'=>'Follow Our Journey',
      'contact_social_description'=>'Discover wedding inspirations and island moments.',
      'contact_facebook_url'=>'https://www.facebook.com/',
      'contact_instagram_url'=>'https://www.instagram.com/',
      'contact_tiktok_url'=>'https://www.tiktok.com/',
      'home_loader_enabled'=>'1',
      'home_loader_text'=>'Welcome to {site_name}',
      'home_loader_style'=>'heart',
      'index_loader_enabled'=>'1',
      'index_loader_text'=>'Creating moments that last forever',
      'index_loader_style'=>'heart',
      'home_carousel_style'=>'orbit',
      'index_carousel_style'=>'depth',
      'about_eyebrow'=>'Discover Our Passion',
      'about_title'=>'About Isla De Amor',
      'about_description'=>'Isla De Amor is a wedding planning platform dedicated to creating unforgettable celebrations of love. Our team helps couples plan every detail of their special day, from choosing the perfect venue to organizing catering, photography, decorations, and more.',
      'story_title'=>'Our Story',
      'story_description'=>'We believe every love story deserves a beautiful beginning through personalized planning and creative event styling.',
      'mission_title'=>'Our Mission',
      'mission_description'=>'We make wedding planning simple, joyful, and stress-free by connecting couples with trusted services.',
      'vision_title'=>'Our Vision',
      'vision_description'=>'We aim to become a trusted platform where couples can plan their dream wedding with confidence.'
    ];
    $settings=array_merge($settings,app_theme_defaults());
    foreach(hpHomepageImageDefaults() as $key=>$path) $settings[$key]=$path;
    $storedSettingKeys = [];
    foreach($pdo->query('SELECT content_key, content_value FROM homepage_content')->fetchAll() as $r) {
      $settings[$r['content_key']]=$r['content_value'];
      $storedSettingKeys[$r['content_key']] = true;
    }
    $defaultHomeServices = $pdo->query("SELECT id FROM services WHERE status = 'published' ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_COLUMN);
    $defaultIndexServices = $pdo->query("SELECT id FROM services WHERE status = 'published' AND is_available = 1 ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_COLUMN);
    if (!array_key_exists('home_featured_services', $settings)) $settings['home_featured_services'] = implode(',', array_map('intval', $defaultHomeServices));
    if (!array_key_exists('index_featured_services', $settings)) $settings['index_featured_services'] = implode(',', array_map('intval', $defaultIndexServices));
    if (!isset($storedSettingKeys['home_loader_style'])) $settings['home_loader_style'] = $settings['loader_second_style'] ?? 'heart';
    if (!isset($storedSettingKeys['home_loader_text'])) $settings['home_loader_text'] = $settings['loader_second_text'] ?? 'Welcome to {site_name}';
    if (!isset($storedSettingKeys['home_loader_enabled'])) $settings['home_loader_enabled'] = $settings['loader_second_enabled'] ?? '1';
    if (!isset($storedSettingKeys['index_loader_style'])) $settings['index_loader_style'] = $settings['loader_third_style'] ?? 'heart';
    if (!isset($storedSettingKeys['index_loader_text'])) $settings['index_loader_text'] = $settings['loader_third_text'] ?? 'Creating moments that last forever';
    if (!isset($storedSettingKeys['index_loader_enabled'])) $settings['index_loader_enabled'] = $settings['loader_third_enabled'] ?? '1';
    unset(
      $settings['loader_style'],
      $settings['loader_second_enabled'],
      $settings['loader_second_text'],
      $settings['loader_second_style'],
      $settings['loader_third_enabled'],
      $settings['loader_third_text'],
      $settings['loader_third_style'],
      $settings['home_hero_effect'],
      $settings['home_hero_effect_enabled'],
      $settings['index_hero_effect'],
      $settings['index_hero_effect_enabled'],
      $settings['home_carousel_gallery_ids'],
      $settings['index_carousel_gallery_ids']
    );
    $settings['site_name']=app_site_name();
    $themeFonts=['DM Sans','Playfair Display','Arial','Georgia','Verdana','Trebuchet MS','Allura','Bodoni Moda','Cinzel','Cormorant Garamond','Crimson Text','EB Garamond','Great Vibes','Lora','Libre Baskerville','Marcellus','Parisienne','Pinyon Script','Prata','Sacramento','Tangerine'];
    foreach(app_theme_defaults() as $key=>$default){
      $value=(string)($settings[$key]??$default);
      $isFont=strpos($key,'_font_')!==false;
      $settings[$key]=$isFont
        ? (in_array($value,$themeFonts,true)?$value:$default)
        : (preg_match('/\A#[0-9a-f]{6}\z/i',$value)?strtolower($value):$default);
    }
    $imageUrls=[];
    foreach(hpHomepageImageDefaults() as $key=>$fallback) {
      $path=(string)($settings[$key]??$fallback);
      if(!preg_match('#\Auploads/gallery/homepage-[a-z0-9_-]+-[a-f0-9]{24}\.(?:png|jpg|webp)\z#i',$path)||!is_file(app_path($path))) $path=$fallback;
      $settings[$key]=$path;
      $imageUrls[$key]=url($path);
    }
    $visibility = $editor && admin_is_authorized() ? '' : ' WHERE is_published = 1';
    $stmt=$pdo->query('SELECT id,couple_names,quote_text,is_published,sort_order FROM testimonials' . $visibility . ' ORDER BY sort_order,id');
    hpJson(200,['success'=>true,'settings'=>$settings,'image_urls'=>$imageUrls,'logo_url'=>app_site_logo_url(),'testimonials'=>$stmt->fetchAll()]);
  }
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') hpJson(405,['success'=>false,'message'=>'Method not allowed.']);
  $admin=$_SESSION['admin']??null;
  if (!is_array($admin)||empty($admin['id'])||!in_array($admin['role']??'', ['owner','admin'], true)) hpJson(403,['success'=>false,'message'=>'Admin login required.']);
  $input=json_decode((string)file_get_contents('php://input'),true); if(!is_array($input)) $input=$_POST;
  $token=$_SERVER['HTTP_X_CSRF_TOKEN']??($input['csrf_token']??'');
  if(!is_string($token)||$token===''||!hash_equals((string)($_SESSION['csrf_token']??''),$token)) hpJson(419,['success'=>false,'message'=>'Session expired. Refresh and try again.']);
  if(isset($input['settings'])&&!is_array($input['settings'])) hpJson(422,['success'=>false,'message'=>'Homepage settings must be submitted as a list of fields.']);
  if (($input['action'] ?? '') === 'upload_logo') {
    $file=$_FILES['logo']??null;
    if(!is_array($file)) hpJson(422,['success'=>false,'message'=>'Choose an image file to upload.']);
    $uploadError=(int)($file['error']??UPLOAD_ERR_NO_FILE);
    if($uploadError===UPLOAD_ERR_NO_FILE) hpJson(422,['success'=>false,'message'=>'Choose an image file to upload.']);
    if($uploadError!==UPLOAD_ERR_OK) hpJson(422,['success'=>false,'message'=>'The upload did not complete. Check the file size limit and try again.']);
    $temporaryPath=(string)($file['tmp_name']??'');
    $fileSize=(int)($file['size']??0);
    if($temporaryPath===''||!is_uploaded_file($temporaryPath)||$fileSize<1||$fileSize>UPLOAD_MAX_BYTES) hpJson(422,['success'=>false,'message'=>'The logo must be an uploaded image no larger than 4 MB.']);
    $finfo=new finfo(FILEINFO_MIME_TYPE);
    $mime=$finfo->file($temporaryPath);
    $extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    if(!is_string($mime)||!isset($extensions[$mime])) hpJson(422,['success'=>false,'message'=>'Use a PNG, JPG, or WebP logo image.']);
    $dimensions=getimagesize($temporaryPath);
    if($dimensions===false||$dimensions[0]<16||$dimensions[1]<16||$dimensions[0]>4096||$dimensions[1]>4096) hpJson(422,['success'=>false,'message'=>'The logo dimensions must be between 16 and 4096 pixels.']);
    $directory=app_path('images/logo');
    if(!is_dir($directory)&&!mkdir($directory,0755,true)&&!is_dir($directory)) hpJson(500,['success'=>false,'message'=>'The logo folder is not writable.']);
    $logoPath='images/logo/site-logo-'.bin2hex(random_bytes(12)).'.'.$extensions[$mime];
    $absolutePath=app_path($logoPath);
    if(!move_uploaded_file($temporaryPath,$absolutePath)) hpJson(500,['success'=>false,'message'=>'The uploaded logo could not be saved.']);
    try {
      $pdo->beginTransaction();
      $saveLogo=$pdo->prepare('INSERT INTO homepage_content(content_key,content_value) VALUES(?,?) ON DUPLICATE KEY UPDATE content_value=VALUES(content_value)');
      $saveLogo->execute(['site_logo_path',$logoPath]);
      $pdo->commit();
    } catch(Throwable $uploadError) {
      if($pdo->inTransaction()) $pdo->rollBack();
      if(is_file($absolutePath)&&!unlink($absolutePath)) error_log('[homepage_content] Unable to remove an uncommitted logo upload.');
      throw $uploadError;
    }
    hpJson(200,['success'=>true,'message'=>'Site logo updated across the website.','logo_path'=>$logoPath,'logo_url'=>url($logoPath)]);
  }
  if (($input['action'] ?? '') === 'upload_homepage_image') {
    $key=(string)($input['image_key']??'');
    $defaults=hpHomepageImageDefaults();
    if(!array_key_exists($key,$defaults)) hpJson(422,['success'=>false,'message'=>'Choose a valid homepage image section.']);
    $file=$_FILES['image']??null;
    if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) hpJson(422,['success'=>false,'message'=>'Choose an image file to upload.']);
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) hpJson(422,['success'=>false,'message'=>'The upload did not complete. Check the file size limit and try again.']);
    $temporaryPath=(string)($file['tmp_name']??'');
    $fileSize=(int)($file['size']??0);
    if($temporaryPath===''||!is_uploaded_file($temporaryPath)||$fileSize<1||$fileSize>UPLOAD_MAX_BYTES) hpJson(422,['success'=>false,'message'=>'The homepage image must be an uploaded image no larger than 4 MB.']);
    $finfo=new finfo(FILEINFO_MIME_TYPE);
    $mime=$finfo->file($temporaryPath);
    $extensions=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    $dimensions=getimagesize($temporaryPath);
    if(!is_string($mime)||!isset($extensions[$mime])||$dimensions===false||($dimensions['mime']??'')!==$mime) hpJson(422,['success'=>false,'message'=>'Use a valid PNG, JPG, or WebP image.']);
    if($dimensions[0]<16||$dimensions[1]<16||$dimensions[0]>4096||$dimensions[1]>4096) hpJson(422,['success'=>false,'message'=>'The image dimensions must be between 16 and 4096 pixels.']);
    $directory=UPLOADS_PATH.'/gallery';
    if(!is_dir($directory)||!is_writable($directory)) hpJson(500,['success'=>false,'message'=>'The existing uploads/gallery folder is not writable.']);
    $filename='homepage-'.$key.'-'.bin2hex(random_bytes(12)).'.'.$extensions[$mime];
    $relativePath='uploads/gallery/'.$filename;
    $absolutePath=app_path($relativePath);
    if(!move_uploaded_file($temporaryPath,$absolutePath)) hpJson(500,['success'=>false,'message'=>'The homepage image could not be saved.']);
    try {
      $saveImage=$pdo->prepare('INSERT INTO homepage_content(content_key,content_value) VALUES(?,?) ON DUPLICATE KEY UPDATE content_value=VALUES(content_value)');
      $saveImage->execute([$key,$relativePath]);
    } catch(Throwable $uploadError) {
      if(is_file($absolutePath)&&!unlink($absolutePath)) error_log('[homepage_content] Unable to remove an uncommitted homepage image.');
      throw $uploadError;
    }
    hpJson(200,['success'=>true,'message'=>'Homepage image updated. Refresh the customer homepage to see the change.','image_key'=>$key,'image_url'=>url($relativePath)]);
  }
  $themeDefaults=app_theme_defaults();
  $allowed=array_merge(['site_name','login_customer_eyebrow','login_customer_title','login_customer_title_accent','login_customer_description','login_customer_quote','login_customer_location','login_customer_footer','login_admin_eyebrow','login_admin_title','login_admin_title_accent','login_admin_description','login_admin_quote','login_admin_location','home_loader_enabled','home_loader_text','home_loader_style','index_loader_enabled','index_loader_text','index_loader_style','home_carousel_style','index_carousel_style','home_featured_services','index_featured_services','hero_eyebrow','hero_title','services_eyebrow','services_title','expo_title','expo_description','expo_date','stat_weddings','stat_venues','stat_satisfaction','stat_packages','booking_theme_title','booking_theme_options','freebies_title','freebies_description','freebies_items','inspiration_eyebrow','inspiration_description','inspiration_title','inspiration_title_accent','experience_eyebrow','experience_label','experience_title','experience_title_accent','experience_description','isla_eyebrow','isla_title','isla_title_accent','isla_description','promise_eyebrow','promise_title','promise_title_accent','promise_title_final','promise_description','freebies_eyebrow','featured_eyebrow','featured_title','featured_description','contact_eyebrow','contact_title','contact_description','contact_location_line1','contact_location_line2','contact_location_line3','contact_phone_1','contact_phone_2','contact_email_1','contact_email_2','contact_hours_weekdays','contact_hours_saturday','contact_hours_sunday','contact_social_title','contact_social_description','contact_facebook_url','contact_instagram_url','contact_tiktok_url','about_eyebrow','about_title','about_description','story_title','story_description','mission_title','mission_description','vision_title','vision_description'],array_keys($themeDefaults));
  if (array_key_exists('site_name', $input['settings'] ?? [])) {
    $siteName = $input['settings']['site_name'];
    if (!is_string($siteName)) hpJson(422,['success'=>false,'message'=>'The website name must be submitted as text.']);
    $siteName = trim($siteName);
    if ($siteName === '' || mb_strlen($siteName) > 80 || preg_match('/[\x00-\x1F\x7F]/u', $siteName) !== 0) {
      hpJson(422,['success'=>false,'message'=>'Enter a website name between 1 and 80 characters.']);
    }
    $input['settings']['site_name'] = $siteName;
  }
  $themeFonts=['DM Sans','Playfair Display','Arial','Georgia','Verdana','Trebuchet MS','Allura','Bodoni Moda','Cinzel','Cormorant Garamond','Crimson Text','EB Garamond','Great Vibes','Lora','Libre Baskerville','Marcellus','Parisienne','Pinyon Script','Prata','Sacramento','Tangerine'];
  foreach($themeDefaults as $key=>$default){
    if(!isset($input['settings'][$key])) continue;
    if(!is_string($input['settings'][$key])) hpJson(422,['success'=>false,'message'=>'Theme settings must be submitted as text values.']);
    $value=$input['settings'][$key];
    if(strpos($key,'_font_')!==false){
      if(!in_array($value,$themeFonts,true)) hpJson(422,['success'=>false,'message'=>'Choose a font from the available list.']);
    }elseif(!preg_match('/\A#[0-9a-f]{6}\z/i',$value)){
      hpJson(422,['success'=>false,'message'=>'Theme colors must use a valid six-digit hex color.']);
    }
  }
  foreach (['home_loader_enabled','index_loader_enabled'] as $key) {
    if (!array_key_exists($key, $input['settings'] ?? [])) continue;
    if (!in_array((string)$input['settings'][$key], ['0', '1'], true)) {
      hpJson(422,['success'=>false,'message'=>'Loader visibility must be enabled or disabled.']);
    }
  }
  foreach (['home_loader_text','index_loader_text'] as $key) {
    if (!array_key_exists($key, $input['settings'] ?? [])) continue;
    $value = $input['settings'][$key];
    if (!is_string($value) || trim($value) === '' || mb_strlen($value) > 180
        || preg_match('/[\x00-\x1F\x7F]/u', $value) !== 0) {
      hpJson(422,['success'=>false,'message'=>'Enter loader messages between 1 and 180 characters.']);
    }
  }
  foreach (['home_loader_style', 'index_loader_style'] as $key) {
    if (array_key_exists($key, $input['settings'] ?? [])
        && !in_array($input['settings'][$key], [
          'heart', 'rings', 'petals', 'bouquet', 'diamond',
          'champagne', 'bells', 'dove', 'cake', 'confetti',
        ], true)) {
      hpJson(422,['success'=>false,'message'=>'Choose one of the 10 available wedding loader designs.']);
    }
  }
  $carouselStyles = ['orbit', 'depth', 'stack', 'slider', 'filmstrip', 'mosaic', 'ribbon', 'coverflow', 'fade', 'wheel'];
  foreach (['home_carousel_style', 'index_carousel_style'] as $key) {
    if (array_key_exists($key, $input['settings'] ?? [])
        && !in_array($input['settings'][$key], $carouselStyles, true)) {
      hpJson(422,['success'=>false,'message'=>'Choose one of the 10 available carousel designs.']);
    }
  }
  foreach (['home_featured_services', 'index_featured_services'] as $key) {
    if (!array_key_exists($key, $input['settings'] ?? [])) continue;
    $value = $input['settings'][$key];
    if (!is_string($value) || ($value !== '' && !preg_match('/\A\d+(?:,\d+)*\z/', $value))) {
      hpJson(422,['success'=>false,'message'=>'Choose valid services for each page.']);
    }
    $serviceIds = $value === '' ? [] : array_values(array_unique(array_map('intval', explode(',', $value))));
    if ($serviceIds) {
      $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
      $check = $pdo->prepare("SELECT id FROM services WHERE status = 'published' AND id IN ({$placeholders})");
      $check->execute($serviceIds);
      $validIds = array_map('intval', $check->fetchAll(PDO::FETCH_COLUMN));
      if (count($validIds) !== count($serviceIds)) {
        hpJson(422,['success'=>false,'message'=>'One or more selected services are no longer available for that page.']);
      }
      $input['settings'][$key] = implode(',', $serviceIds);
    }
  }
  $pdo->beginTransaction();
  foreach($allowed as $key){
    if(!array_key_exists($key,$input['settings']??[]))continue;
    $value=trim((string)($input['settings'][$key]??''));
    $maxLength = in_array($key, ['home_featured_services', 'index_featured_services'], true) ? 65535 : 1000;
    if(mb_strlen($value)>$maxLength) throw new InvalidArgumentException('A homepage field is too long.');
    $s=$pdo->prepare('INSERT INTO homepage_content(content_key,content_value) VALUES(?,?) ON DUPLICATE KEY UPDATE content_value=VALUES(content_value)');
    $s->execute([$key,$value]);
  }
  if(isset($input['testimonials'])&&is_array($input['testimonials'])){
    $seen=[]; foreach($input['testimonials'] as $i=>$t){ if(!is_array($t)) continue; $id=(int)($t['id']??0);$name=trim((string)($t['couple_names']??''));$quote=trim((string)($t['quote_text']??''));$published=!empty($t['is_published'])?1:0; if($name===''||$quote==='') continue; if(mb_strlen($name)>180||mb_strlen($quote)>1000) throw new InvalidArgumentException('A testimonial is too long.'); if($id>0){$s=$pdo->prepare('UPDATE testimonials SET couple_names=?,quote_text=?,is_published=?,sort_order=? WHERE id=?');$s->execute([$name,$quote,$published,($i+1)*10,$id]);$seen[]=$id;}else{$s=$pdo->prepare('INSERT INTO testimonials(couple_names,quote_text,is_published,sort_order) VALUES(?,?,?,?)');$s->execute([$name,$quote,$published,($i+1)*10]);$seen[]=(int)$pdo->lastInsertId();}}
    if(isset($input['delete_ids'])&&is_array($input['delete_ids'])&&count($input['delete_ids'])>0&&trim((string)($input['confirm_word']??''))!=='DELETE'){http_response_code(422);echo json_encode(['success'=>false,'message'=>'Deletion confirmation is required.']);exit;}if(isset($input['delete_ids'])&&is_array($input['delete_ids'])){foreach($input['delete_ids'] as $id){$s=$pdo->prepare('DELETE FROM testimonials WHERE id=?');$s->execute([(int)$id]);}}
  }
  $pdo->commit(); hpJson(200,['success'=>true,'message'=>'Homepage content saved.']);
} catch(Throwable $e){if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();error_log('[homepage_content] '.$e->getMessage());hpJson($e instanceof InvalidArgumentException ? 422 : 500,['success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Homepage content is temporarily unavailable.']);}
