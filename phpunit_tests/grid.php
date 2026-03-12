<?
include '../autoload.php';
class cliStartTest extends PHPUnit_Framework_TestCase {
    public function testStart() {
        $arrCheck[] = array(
            'params' => array(
                'min' => 10,
                'max' => 100,
                'step' => 10,
                'profit' => 10
            ),
            'result' => array(
                array('buy' => 10,  'sell' => 20),
                array('buy' => 20,  'sell' => 30),
                array('buy' => 30,  'sell' => 40),
                array('buy' => 40,  'sell' => 50),
                array('buy' => 50,  'sell' => 60),
                array('buy' => 60,  'sell' => 70),
                array('buy' => 70,  'sell' => 80),
                array('buy' => 80,  'sell' => 90),
                array('buy' => 90,  'sell' => 100),
                array('buy' => 100, 'sell' => 110),
            ),
        );
        $arrCheck[] = array(
            'params' => array(
                'min' => 10,
                'max' => 95,
                'step' => 10,
                'profit' => 10
            ),
            'result' => array(
                array('buy' => 10,  'sell' => 20),
                array('buy' => 20,  'sell' => 30),
                array('buy' => 30,  'sell' => 40),
                array('buy' => 40,  'sell' => 50),
                array('buy' => 50,  'sell' => 60),
                array('buy' => 60,  'sell' => 70),
                array('buy' => 70,  'sell' => 80),
                array('buy' => 80,  'sell' => 90),
                array('buy' => 90,  'sell' => 100),
            ),
        );
        $arrCheck[] = array(
            'params' => array(
                'min' => 10,
                'max' => 100,
                'step' => 10,
                'profit' => 5
            ),
            'result' => array(
                array('buy' => 10,  'sell' => 15),
                array('buy' => 20,  'sell' => 25),
                array('buy' => 30,  'sell' => 35),
                array('buy' => 40,  'sell' => 45),
                array('buy' => 50,  'sell' => 55),
                array('buy' => 60,  'sell' => 65),
                array('buy' => 70,  'sell' => 75),
                array('buy' => 80,  'sell' => 85),
                array('buy' => 90,  'sell' => 95),
                array('buy' => 100, 'sell' => 105),
            ),
        );
        $arrCheck[] = array(
            'params' => array(
                'min' => 100,
                'max' => 99,
                'step' => 1,
                'profit' => 5
            ),
            'result' => array(),
        );
        $arrCheck[] = array(
            'params' => array(
                'min' => 1,
                'max' => 1.6,
                'step' => 0.1,
                'profit' => 0.2
            ),
            'result' => array(
                array('buy' => 1,   'sell' => 1.2),
                array('buy' => 1.1, 'sell' => 1.3),
                array('buy' => 1.2, 'sell' => 1.4),
                array('buy' => 1.3, 'sell' => 1.5),
                array('buy' => 1.4, 'sell' => 1.6),
                array('buy' => 1.5, 'sell' => 1.7),
                array('buy' => 1.6, 'sell' => 1.8),
            ),
        );
        
        foreach($arrCheck as $checkParams) {
            $this->assertEquals(\moneyGrid\create($checkParams['params']), $checkParams['result']);
        }
    }
}