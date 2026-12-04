<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/session.php';
require_once __DIR__.'/database.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
function cp_out(int $c,array $d):never{http_response_code($c);echo json_encode($d);exit;}
$u=$_SESSION['user']??null;if(!is_array($u)||empty($u['id']))cp_out(401,['success'=>false,'message'=>'Please sign in to view payments.']);
try{$pdo=islaDatabase();$s=$pdo->prepare("SELECT p.id,p.amount,p.payment_method,p.reference_code,p.status,p.paid_at,p.created_at,b.booking_code,b.package_name,b.wedding_date FROM payments p INNER JOIN bookings b ON b.id=p.booking_id WHERE b.user_id=:uid ORDER BY p.created_at DESC");$s->execute(['uid'=>(int)$u['id']]);cp_out(200,['success'=>true,'payments'=>$s->fetchAll()]);}catch(Throwable $e){error_log('Customer payments: '.$e->getMessage());cp_out(503,['success'=>false,'message'=>'Payment history is temporarily unavailable.']);}
