<?php

$result = array();
$result['arSettings'] = $db->get('setting');

$result['save'] = array(
	'settingId'    => '',
    'strategy'     => 1,
	'min'          => '',
	'max'          => '',
	'step'         => '',
	'profit'       => '',
	'amount'       => '',
    'prepayBtc'      => 0,
    'prepayCny'      => 0,
    'prepayAmount'   => 0,
    'targetNetAsset' => 0,
);

function getPostFloat($key)
{
	if ( ! empty($_POST[$key])) {
		$value = trim($_POST[$key]);
		$value = str_replace(',', '.', $value);
		$value = (float)$value;
	} else {
		$value = '';
	}

	return $value;
}

$arError = array();

if ( ! empty($_POST['save'])) {
	$arSave = array();

	$result['save']['settingId'] = ( ! empty($_POST['settingId'] )) ? (int)$_POST['settingId'] : '';
    
	$validSetting = false;
    
	foreach ($result['arSettings'] as $arSetting) {
		if ($result['save']['settingId'] == $arSetting['id']) {
			$validSetting = true;
            
			break;
		}
	}

	if ($validSetting == false) {
		$arError[] = 'Выберите профиль';
	}

	$result['save']['min']  = getPostFloat('min');
	$result['save']['max']  = getPostFloat('max');
	$result['save']['step'] = getPostFloat('step');
	$result['save']['profit'] = getPostFloat('profit');
	$result['save']['amount'] = getPostFloat('amount');
	$result['save']['strategy'] = abs(intval($_POST['strategy']));

    if ($result['save']['strategy'] == 5 ||
        $result['save']['strategy'] == 6 ||
        $result['save']['strategy'] == 7
    ) {
        $result['save']['prepayBtc'] = getPostFloat('prepayBtc');
        $result['save']['prepayCny'] = getPostFloat('prepayCny');
        $result['save']['targetNetAsset'] = getPostFloat('targetNetAsset');

        if ($result['save']['prepayBtc'] == 0) {
            $arError[] = 'Аванс по BTC не может быть равным нулю';
        }

        if ($result['save']['prepayCny'] == 0) {
            $arError[] = 'Аванс по CNY не может быть равным нулю';
        }

        if ($result['save']['strategy'] != 7) {
            $result['save']['prepayAmount'] = getPostFloat('prepayAmount');
            if ($result['save']['prepayAmount'] == 0) {
                $arError[] = 'Размер авансового лота не может быть равным нулю';
            }
        }

        if ($result['save']['targetNetAsset'] > 0) {
            $apiStatistic = $db->where('apiId', $result['save']['settingId'])->orderBy('time', 'desc')->getOne('apiStatistics');
            if ($apiStatistic['netAsset'] >= $result['save']['targetNetAsset']) {
                $arError[] = 'Цель по балансу не может быть меньшей или равной текущему балансу';
            }
        }
    }

	if ($result['save']['min'] < 0.001) {
		$arError[] = 'Минимальная цена должна быть положительным числом';
    }
    
	if ($result['save']['max'] < 0.001) {
		$arError[] = 'Максимальная цена должна быть положительным числом';
    }
    
	if ($result['save']['min'] >= 0.01 &&
        $result['save']['max'] >= 0.01 &&
        $result['save']['min'] >= $result['save']['max']
	) {
		$arError[] = 'Максимальная цена должна быть выше минимальной цены';
	}

	if ($result['save']['step'] < 0.001) {
		$arError[] = 'Размер шага должен быть положительным числом';
    }

	if ($result['save']['profit'] < 0.001) {
		$arError[] = 'Доход со сделки должен быть положительным числом';
    }

	if ($result['save']['profit'] < 0.001) {
		$arError[] = 'Размер лота должен быть положительным числом';
    }

	if ($result['save']['strategy'] < 1 || $result['save']['strategy'] > 7) {
		$arError[] = 'Неверно выбрана стратегия';
    }

	if (count($arError) == 0) {
        $gridOrderId = $db->insert('gridOrders', $result['save']);
        $result['save']['id'] = $gridOrderId;
        $arOrders = \moneyBot\getOrders($result['save']);

        foreach ($arOrders as $order) {
            if ($result['save']['strategy'] == 7) {
                $order['locked'] = 1;
            }
            
            $db->insert('orderItems', array_merge($order, array('amount' => $result['save']['amount'])));
        }

		ob_clean();
		header('Location: http://'. $_SERVER['SERVER_NAME'] .'/admin/?page=orders-grid-show&id='. $gridOrderId);
		exit;
	}
}

?>
<?php if (count($arError) > 0) { ?>
<p class="text-danger">
    <strong>Ошибки:</strong>
    <br><?= implode('<br>', $arError); ?>
</p><hr>
<?php } ?>
<div class="row">
    <div class="col-md-4">
        <form id="tab" method='post' action="">
            <div class="form-group">
                <label>Профиль</label>
                <select name="settingId" id="settingId" class="form-control">
                    <option value="">Выберите профиль</option>
                    <? foreach ($result['arSettings'] as $arSetting) { ?>
                    <option value="<?=$arSetting['id']?>"<?= $result['save']['settingId'] == $arSetting['id'] ? ' selected' : '' ?>>
                    <?=htmlspecialchars($arSetting['name'])?></option>
                    <? } ?>
                </select>
            </div>
            <div class="form-group">
                <label>Стратегия</label>
                <select name="strategy" id="strategy" class="form-control">
                    <option value="1"<?= $result['save']['strategy'] == 1 ? ' selected' : '' ?>>Простая</option>
                    <option value="2"<?= $result['save']['strategy'] == 2 ? ' selected' : '' ?>>Капитализация</option>
                    <option value="3"<?= $result['save']['strategy'] == 3 ? ' selected' : '' ?>>Реверс</option>
                    <option value="4"<?= $result['save']['strategy'] == 4 ? ' selected' : '' ?>>Реверс + Капитализация</option>
                    <option value="5"<?= $result['save']['strategy'] == 5 ? ' selected' : '' ?>>Адаптивная</option>
                    <option value="6"<?= $result['save']['strategy'] == 6 ? ' selected' : '' ?>>Адаптивная + Капитализация</option>
                    <option value="7"<?= $result['save']['strategy'] == 7 ? ' selected' : '' ?>>Адаптивная №2</option>
                </select>
            </div>
            <br>
            <div class="row">
                <div class="col-xs-6">
                    <div class="form-group">
                        <label>Максимальная цена</label>
                        <div class="input-group">
                            <input type="text" value="<?= htmlspecialchars($result['save']['max']) ?>" name='max' class="form-control">
                            <div class="input-group-addon"><small>CNY</small></div>
                        </div>
                    </div>
                </div>
                <div class="col-xs-6">
                    <div class="form-group">
                        <label>Минимальная цена</label>
                        <div class="input-group">
                            <input type="text" value="<?= htmlspecialchars($result['save']['min']) ?>" name='min' class="form-control">
                            <div class="input-group-addon"><small>CNY</small></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label>Размер шага</label> 
                <div class="input-group">
                    <input type="text" value="<?= htmlspecialchars($result['save']['step']) ?>" name='step' class="form-control">
                    <div class="input-group-addon"><small>CNY</small></div>
                </div>
            </div>
            <div class="form-group">
                <label>Доход с одной сделки</label>
                <div class="input-group">
                    <input type="text" value="<?= htmlspecialchars($result['save']['profit']) ?>" name='profit' class="form-control">
                    <div class="input-group-addon"><small>CNY</small></div>
                </div>
            </div>
            <div class="form-group">
                <label>Размер лота</label>
                <div class="input-group">
                    <input type="text" value="<?= htmlspecialchars($result['save']['amount']) ?>" name='amount' class="form-control">
                    <div class="input-group-addon"><small>BTC</small></div>
                </div>
            </div>
            <div class="hidden" id="adaptive-controls">
                <br>
                <div class="row">
                    <div class="col-xs-6">
                        <div class="form-group">
                            <label>Аванс по BTC</label>
                            <div class="input-group">
                                <input type="text" value="<?= htmlspecialchars($result['save']['prepayBtc']) ?>" name='prepayBtc' class="form-control">
                                <div class="input-group-addon"><small>BTC</small></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xs-6">
                        <div class="form-group">
                            <label>Аванс по CNY</label>
                            <div class="input-group">
                                <input type="text" value="<?= htmlspecialchars($result['save']['prepayCny']) ?>" name='prepayCny' class="form-control">
                                <div class="input-group-addon"><small>CNY</small></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-group" id="prepayAmount">
                    <label>Размер авансового лота</label>
                    <div class="input-group">
                        <input type="text" value="<?= htmlspecialchars($result['save']['prepayAmount']) ?>" name='prepayAmount' class="form-control">
                        <div class="input-group-addon"><small>BTC</small></div>
                    </div>
                    <small class="help-block">*без учета размера основного лота</small>
                </div>
                <div class="form-group">
                    <label>Цель по балансу</label>
                    <div class="input-group">
                        <input type="text" value="<?= htmlspecialchars($result['save']['targetNetAsset']) ?>" name='targetNetAsset' class="form-control">
                        <div class="input-group-addon"><small>CNY</small></div>
                    </div>
                    <small class="help-block">*баланс на аккаунте при достижении которого нужно остановить сетку</small>
                </div>
            </div>
            <div class="btn-toolbar list-toolbar">
                <button class="btn btn-primary" name='save' value='y'><i class="fa fa-save"></i> Сохранить</button>
            </div>
        </form>
    </div>
</div>
<script>
    var change = function() {
        var val = $('#strategy :selected').val();
        if (val == 5 || val == 6 || val == 7) {
			$('#adaptive-controls').removeClass("hidden").addClass("show");
            if (val == 7) {
                $('#prepayAmount').removeClass("show").addClass("hidden");
            } else {
                $('#prepayAmount').removeClass("hidden").addClass("show");
            }
        } else {
			$('#adaptive-controls').removeClass("show").addClass("hidden");
        }
    }
    change();
	$('select#strategy').change(change);
</script>