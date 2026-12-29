    <?php
require "./utils.php";
require_once '../../fun.php';

use utils as util;

error_reporting(0);

$columns = [
    ['data' => 'cc' , 'dt' => 1],
    ['data' => 'mes' , 'dt' => 2],
    ['data' => 'cvv' , 'dt' => 3],
//    ['data' => '' , 'dt' => 4],
    ['data' => 'type_die' , 'dt' => 5],
    ['data' => 'dt_cadsatro' , 'dt' => 6],
    ['data' => 'urlchecker' , 'dt' => 7],
];

$comp = "";

if (!empty($_REQUEST['dates'])){
    $j = json_decode($_REQUEST['dates'] , true);
    if (!empty($j['datestart']) and !empty($j['dateend'])){
        $comp .= " and dt_cadsatro BETWEEN '".$j['datestart']."' and '".$j['dateend']."'";
    }
}

if (!empty($_REQUEST['type'])){
    $comp .= " and type_die = '{$_REQUEST['type']}'";
}

$query = "select * from ccsdies where 1" . $comp;


$pdo = getConnectionSqlite();

$result = $pdo->prepare($query);
$result->execute();
$number_filter_row = sizeof($result->fetchAll());

$query_recordsTotal = 'select count(*) as total from ccsdies';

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
    $hash = base64_encode($linha['cc'].'-'.$linha['type_die']);
    $sub_array = [];
    $sub_array[] = '<input type="checkbox" id="checker-'.$hash.'" name="checkerValue" onclick="setvaluechecked('.$hash.')">';
    $sub_array[] = $linha['cc'];
    $sub_array[] = $linha['mes'].'/'.$linha['ano'];
    $sub_array[] = $linha['cvv'];
    $sub_array[] = $linha['bandeira'].' '.$linha['nivel'].' '.$linha['banco'].' '.$linha['pais'];
    $sub_array[] = $linha['nome'].' '.$linha['cpf'];
    $sub_array[] = $linha['type_die'];
    $sub_array[] = date("d/m/Y H:i:s" , strtotime($linha['dt_cadsatro']));
    $sub_array[] = $linha['urlchecker'];
    $data_json[] = $sub_array;

}

$output = array(
    "draw"              => isset ( $_REQUEST['draw'] ) ? intval( $_REQUEST['draw'] ) : 0,
    "recordsTotal"      =>  $recordsTotal,
    "recordsFiltered"   =>  $number_filter_row,
    "data"              =>  $data_json,
   // "query"				=> str_replace(["\n" , "\r" , "\t"] , ' ' , $queryFull),
    "request'"			=> $_REQUEST
);

echo json_encode($output);
