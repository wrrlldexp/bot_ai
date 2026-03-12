<?
class cliStartTest extends PHPUnit_Framework_TestCase {
    public function testStart() {
        $realCheckerPath = realpath(__DIR__.'/../cli/').'/checker.php';
        $dirPids = realpath(__DIR__.'/../pid/');

        // производим запуск после этого должен быть pid воркера
        // и процесс должен существовать
        system('php '.$realCheckerPath.' start');
        $this->assertFileExists($dirPids.'/base.pid');

        $pid = trim(file_get_contents($dirPids.'/base.pid'));
        $this->assertTrue(posix_kill($pid,0));

        // останавливаем - после этого pid воркера существовать не должен
        // процесса также не должно быть
        system('php '.$realCheckerPath.' stop');
        usleep(1000000);
        $this->assertFileNotExists($dirPids.'/base.pid');
        $this->assertFalse(posix_kill($pid,0));

    }
}