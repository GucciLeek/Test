<?php
require "./utils.php";
require_once '../../fun.php';

use utils as util;

$columns = [
    ['data' => 'chat_id' , 'dt' => 1],
    ['data' => 'nome' , 'dt' => 2],
    ['data' => 'saldo' , 'dt' => 3],
    ['data' => 'username' , 'dt' => 4],
    ['data' => 'cadastro' , 'dt' => 7]
];

$comp = "";

if ($_REQUEST['type'] == 'admins'){
    $comp .= " and adm = 1";
}

$query = "select * from usuarios where 1" . $comp;


$pdo = getConnection();

$result = $pdo->prepare($query);
$result->execute();
$number_filter_row = sizeof($result->fetchAll());

$query_recordsTotal = 'select count(*) as total from usuarios';

$statement = $pdo->prepare($query_recordsTotal);
$statement->execute();
$recordsTotal = $statement->fetch()['total'];

$where = util::filter($_REQUEST, $columns);
$order = util::order($_REQUEST, $columns);
$limit = util::limit ($_REQUEST, $columns);

$queryFull = $query . $where . $order . $limit;

$statement = $pdo->prepare($queryFull);
$statement->execute();
$result = $statement->fetchAll();

$data_json = array();
$sub_array = [];

foreach($result as $linha)
{

    $acoes = "";

    $acoes .= '<a href="./edituser.php?user='.$linha['chat_id'].'"><i class="edituser fa-regular fa-pen-to-square"></i></a>';
    $sub_array = [];
    $sub_array[] = $linha['chat_id'];
    $sub_array[] = $linha['nome'];
    $sub_array[] = $linha['saldo'];
    $sub_array[] = '<a target="_black" href="https://t.me/'.$linha['username'].'">'.$linha['username'].'</a>';
    $sub_array[] = ($linha['adm'] == true) ? 'Sim' :'Não';
    $sub_array[] = ($linha['is_suporte'] == true) ? 'Sim' :'Não';
    $sub_array[] = ($linha['is_banned'] == true) ? 'Sim' :'Não';
    $sub_array[] = date('d/m/Y H:i' , strtotime($linha['cadastro']));
    $sub_array[] = $acoes;
    $data_json[] = $sub_array;

}

$output = array(
    "draw"              => isset ( $_REQUEST['draw'] ) ? intval( $_REQUEST['draw'] ) : 0,
    "recordsTotal"      =>  $recordsTotal,
    "recordsFiltered"   =>  $number_filter_row,
    "data"              =>  $data_json,
//    "query"				=> str_replace(["\n" , "\r" , "\t"] , ' ' , $queryFull),
    "request'"			=> $_REQUEST
);

echo json_encode($output);
