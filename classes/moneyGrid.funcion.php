<?
namespace moneyGrid;

// раскладывает сетку на ордера
function create($arParams) {
	$arReturn = array();

	for($price=$arParams['min']; $price <= $arParams['max']+0.0001; $price += $arParams['step']) {
		$arReturn[] = array(
			'gridOrderId' => $arParams['id'],
			'pricePay' => $price,
			'priceSell' => $price+$arParams['profit']
		);
	}
	return $arReturn;
}