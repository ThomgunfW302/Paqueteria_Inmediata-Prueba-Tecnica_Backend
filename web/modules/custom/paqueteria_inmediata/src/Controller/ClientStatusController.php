<?php

namespace Drupal\paqueteria_inmediata\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Database;

class ClientStatusController extends ControllerBase {

  public function view($tracking_code) {
  $connection = Database::getConnection();
  $pickup = $connection->select('paqueteria_pickups', 'p')
    ->fields('p')
    ->condition('tracking_code', $tracking_code)
    ->execute()
    ->fetchAssoc();

  if (!$pickup) {
    return [
      '#markup' => $this->t('Código de seguimiento no encontrado.'),
    ];
  }
  $audit = $connection->select('paqueteria_pickups_check', 'a')
    ->fields('a')
    ->condition('tracking_code', $tracking_code)
    ->execute()
    ->fetchAssoc();

  $status = $audit && $audit['response_payload']
    ? 'Agendado'
    : 'Pendiente de asignación';

  $markup = '
    <h2>Seguimiento de la solicitud</h2>

    <h3>Datos de la solicitud</h3>
    <p><strong>Código de seguimiento:</strong> '.$tracking_code.'</p>
    <p><strong>Dirección de recogida:</strong> '.$pickup['address'].'</p>
    <p><strong>Oficina destino:</strong> '.$pickup['office'].'</p>
    <p><strong>Entrega el paquete:</strong> '.$pickup['sender_name'].'</p>

    <h3>Estado actual</h3>
    <p><strong>'.$status.'</strong></p>
  ';

  if ($audit && !empty($audit['response_payload'])) {
    $response = json_decode($audit['response_payload'], TRUE);

    $markup .= '
      <h3>Información de la recogida</h3>
      <p><strong>Fecha:</strong> '.$response['pickup_date'].'</p>
      <p><strong>Hora:</strong> '.$response['pickup_time'].'</p>

      <h4>Vehículo asignado</h4>
      <p>
        '.$response['vehicle']['brand'].'<br>
        Tipo: '.$response['vehicle']['type'].'<br>
        Placa: '.$response['vehicle']['plate'].'
      </p>

      <h4>Conductor</h4>
      <p>
        '.$response['driver']['full_name'].'
      </p>
    ';
  }

  return [
    '#markup' => $markup,
  ];
}

}