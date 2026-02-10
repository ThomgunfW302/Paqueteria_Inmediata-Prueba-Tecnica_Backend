<?php

namespace Drupal\paqueteria_inmediata\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Drupal\Core\Database\Database;

class PickupRequestController {

  public function create(Request $request) {
    $data = json_decode($request->getContent(), TRUE);

    if (!$data) {
      throw new BadRequestHttpException('JSON inválido.');
    }

    $required = [
      'address',
      'lat',
      'lng',
      'sender_name',
      'office',
      'callback_url',
    ];

    foreach ($required as $field) {
      if (empty($data[$field])) {
        throw new BadRequestHttpException("El campo {$field} es obligatorio.");
      }
    }

    $tracking_code = 'PKG-' . strtoupper(substr(md5(uniqid()), 0, 8));

    $connection = Database::getConnection();

    $connection->insert('paqueteria_pickups')
      ->fields([
        'tracking_code' => $tracking_code,
        'address' => $data['address'],
        'lat' => $data['lat'],
        'lng' => $data['lng'],
        'sender_name' => $data['sender_name'],
        'office' => $data['office'],
        'callback_url' => $data['callback_url'],
        'created' => time(),
      ])
      ->execute();

    $driver = $connection->select('paqueteria_drivers', 'd')
      ->fields('d')
      ->range(0, 1)
      ->execute()
      ->fetchAssoc();

    $vehicle = $connection->select('paqueteria_vehicles', 'v')
      ->fields('v')
      ->condition('id', $driver['vehicle_id'])
      ->execute()
      ->fetchAssoc();

    $pickup_date = date('d/m/Y', strtotime('+1 day'));
    $pickup_time = date('H:i', strtotime('+2 hours'));

    $callback_payload = [
      'pickup_date' => $pickup_date,
      'pickup_time' => $pickup_time,
      'vehicle' => [
        'brand' => $vehicle['brand'],
        'color' => $vehicle['color'],
        'type' => $vehicle['type'],
        'plate' => $vehicle['plate'],
      ],
      'driver' => [
        'full_name' => $driver['full_name'],
        'document' => $driver['document'],
        'employee_number' => $driver['employee_number'],
      ],
    ];
    $connection->insert('paqueteria_pickups_check')
      ->fields([
        'tracking_code' => $tracking_code,
        'request_ip' => $request->getClientIp(),
        'request_payload' => json_encode($data),
        'request_created' => time(),
      ])
      ->execute();

    $client = \Drupal::httpClient();

    try {
      $client->post($data['callback_url'], [
        'json' => $callback_payload,
        'timeout' => 5,
      ]);
      $connection->update('paqueteria_pickups_check')
      ->fields([
        'response_payload' => json_encode($callback_payload),
        'response_created' => time(),
      ])
      ->condition('tracking_code', $tracking_code)
      ->execute();

      \Drupal::logger('paqueteria_inmediata')->notice(
        'HU2 callback enviado y auditado para @tracking',
        ['@tracking' => $tracking_code]
      );
    }
    catch (\Exception $e) {
      \Drupal::logger('paqueteria_inmediata')->error(
        'Error enviando callback HU2: @message',
        ['@message' => $e->getMessage()]
      );
    }

    \Drupal::logger('paqueteria_inmediata')->notice(
      'HU1 guardado. Tracking: @tracking',
      ['@tracking' => $tracking_code]
    );

    return new JsonResponse([
      'status' => 'success',
      'tracking_code' => $tracking_code,
      'message' => 'Solicitud recibida correctamente.',
    ], 201);
  }
}