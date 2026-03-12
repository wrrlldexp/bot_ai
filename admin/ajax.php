<?
include '../autoload.php';

switch ($_GET['get']) {
    case 'course':
    
        $course['btc'] = $db->orderBy('id', 'desc')->getOne('coin_btc');
        $course['btc']['buy']  = round($course['btc']['buy'], 3);
        $course['btc']['sell'] = round($course['btc']['sell'], 3);
        
        echo json_encode($course);
        
        break;
    case 'statisticForGrid':
    
        $statistics = array();
    
        foreach ($db->where('gridId', intval($_GET['id']))->orderBy('time', 'asc')->get('statistics') as $statistic) {
            $statistics[] = array(
                'date'        => $statistic['time'] * 1000,
                'course'      => $statistic['course'],
                'profitMath'  => $statistic['profitMath'],
                'profitFact'  => $statistic['profitFact'],
                'netAsset'    => $statistic['netAsset'],
                'netAssetSag' => $statistic['netAssetSag'],
            );
        }
        
        echo json_encode($statistics);
        
        break;
    case 'statisticForAccount':
        
        $time = time() - 10 * 365 * 24 * 3600;
        
        if ( ! empty($_GET['days'])) {
            $time = time() - intval($_GET['days']) * 24 * 3600;
        }
        
        $statistics = array();
        
        foreach ($db->where('apiId', intval($_GET['id']))->where('time', $time, '>')->orderBy('time', 'asc')->get('apiStatistics') as $statistic) {
            $statistics[] = array(
                'date'        => $statistic['time'] * 1000,
                'netAsset'    => $statistic['netAsset'],
            );
        }
        
        echo json_encode($statistics);
        
        break;
}
