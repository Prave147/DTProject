<?php
session_start();
header('Content-Type: application/json');

$cartData=[];
if(isset($_SESSION['cart'])){
    foreach($_SESSION['cart'] as $id=>$item){
        $cartData[] = [
            'id'=>$id,
            'name'=>$item['name'],
            'price'=>$item['price'],
            'qty'=>$item['qty'],
            'image'=>$item['image'] ?? 'placeholder.png',
            'category'=>$item['category'] ?? '',
            'farmer'=>$item['farmer'] ?? '',
            'discount'=>$item['discount'] ?? 0,
            'original_price'=>$item['original_price'] ?? 0
        ];
    }
}
echo json_encode($cartData);
