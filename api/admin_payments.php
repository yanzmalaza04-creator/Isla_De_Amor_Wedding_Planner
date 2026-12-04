<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/admin.php';
require_once dirname(__DIR__) . '/config/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function pay_out(int $code,array $data): never { http_response_code($code); echo json_encode($data); exit; }
function pay_admin(): array { $a=admin_current_user(); if(!$a || !admin_is_authorized()) pay_out(401,['success'=>false,'message'=>'Administrator access required.']); return $a; }
$admin=pay_admin(); $pdo=app_db(); $method=$_SERVER['REQUEST_METHOD']??'GET';
if($method==='GET'){
 $where=[];$params=[];
 $q=trim((string)($_GET['q']??'')); if($q!==''){ $where[]='(b.booking_code LIKE :q1 OR b.client_name LIKE :q2 OR b.client_email LIKE :q3 OR p.reference_code LIKE :q4)';$params['q1']='%'.$q.'%';$params['q2']='%'.$q.'%';$params['q3']='%'.$q.'%';$params['q4']='%'.$q.'%';}
 $status=strtolower(trim((string)($_GET['status']??''))); if(in_array($status,['pending','paid','partially_paid','failed','refunded','cancelled'],true)){ $where[]='p.status=:status';$params['status']=$status;}
 $from=(string)($_GET['from']??''); if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)){ $where[]='DATE(p.created_at)>=:from';$params['from']=$from;}
 $to=(string)($_GET['to']??''); if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)){ $where[]='DATE(p.created_at)<=:to';$params['to']=$to;}
 $sql="SELECT p.*,b.booking_code,b.client_name,b.client_email,b.package_name FROM payments p INNER JOIN bookings b ON b.id=p.booking_id";
 if($where)$sql.=' WHERE '.implode(' AND ',$where); $sql.=' ORDER BY p.created_at DESC LIMIT 500';
 $st=$pdo->prepare($sql);$st->execute($params);$rows=$st->fetchAll();
 $stats=$pdo->query("SELECT COUNT(*) total_payments,COALESCE(SUM(status='pending'),0) pending,COALESCE(SUM(status='paid'),0) paid,COALESCE(SUM(status='partially_paid'),0) partially_paid,COALESCE(SUM(status='cancelled'),0) cancelled,COALESCE(SUM(status='failed'),0) failed,COALESCE(SUM(status='refunded'),0) refunded,COALESCE(SUM(CASE WHEN status IN ('paid','partially_paid') THEN amount ELSE 0 END),0) revenue FROM payments")->fetch();
 pay_out(200,['success'=>true,'payments'=>$rows,'stats'=>$stats]);
}
if($method!=='POST')pay_out(405,['success'=>false,'message'=>'Method not allowed.']);
$body=json_decode(file_get_contents('php://input'),true) ?: $_POST;
$token=(string)($_SERVER['HTTP_X_CSRF_TOKEN']??$body['csrf_token']??'');
if(!hash_equals(admin_csrf_token(),$token))pay_out(419,['success'=>false,'message'=>'Session expired. Refresh and retry.']);
$action=(string)($body['action']??'');
if($action==='create'){
 $booking=(int)($body['booking_id']??0);$amount=filter_var($body['amount']??null,FILTER_VALIDATE_FLOAT);
 $method=substr(trim((string)($body['payment_method']??'Manual')),0,80);
 $notes=substr(trim((string)($body['notes']??'')),0,2000);
 if($booking<1||$amount===false||$amount<=0)pay_out(422,['success'=>false,'message'=>'Choose a booking and enter a valid amount.']);
 $check=$pdo->prepare('SELECT id FROM bookings WHERE id=?');$check->execute([$booking]);if(!$check->fetchColumn())pay_out(404,['success'=>false,'message'=>'Booking not found.']);
 $ref='IDA-PAY-'.strtoupper(bin2hex(random_bytes(5)));
 $st=$pdo->prepare("INSERT INTO payments(booking_id,amount,payment_method,reference_code,status,notes) VALUES(?,?,?,?, 'pending',?)");
 $st->execute([$booking,$amount,$method,$ref,$notes]);
 pay_out(201,['success'=>true,'message'=>'Pending payment record created. It is not marked paid until verified.','reference'=>$ref]);
}
if($action==='status'){
 $id=(int)($body['id']??0);$status=strtolower((string)($body['status']??''));
 if(!in_array($status,['pending','paid','partially_paid','failed','refunded','cancelled'],true))pay_out(422,['success'=>false,'message'=>'Invalid payment status.']);
 $st=$pdo->prepare("UPDATE payments SET status=?,paid_at=CASE WHEN ?='paid' THEN COALESCE(paid_at,NOW()) ELSE paid_at END WHERE id=?");
 $st->execute([$status,$status,$id]);if(!$st->rowCount()) { $c=$pdo->prepare('SELECT id FROM payments WHERE id=?');$c->execute([$id]);if(!$c->fetchColumn())pay_out(404,['success'=>false,'message'=>'Payment not found.']);}
 pay_out(200,['success'=>true,'message'=>'Payment status updated.']);
}
pay_out(400,['success'=>false,'message'=>'Unknown action.']);
