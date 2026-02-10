<?php

namespace Drupal\paqueteria_inmediata\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Database;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\Core\Url;

class DriverController extends ControllerBase {

  public function dashboard() {
    $connection = Database::getConnection();
    $current_user_id = $this->currentUser()->id();

    $driver = $connection->select('paqueteria_drivers', 'd')
      ->fields('d')
        ->condition('user_id', $current_user_id)
        ->execute()
        ->fetchAssoc();
    
    if (!$driver) {
        return [
            '#markup' => $this->t(
            'No hay un conductor asociado a este usuario (UID: @uid).',
            ['@uid' => $current_user_id]
            ),
        ];
    }

    $vehicle = $connection->select('paqueteria_vehicles', 'v')
      ->fields('v')
      ->condition('id', $driver['vehicle_id'])
      ->execute()
      ->fetchAssoc();

    $update_url = Url::fromRoute('paqueteria_inmediata.driver_update_location');

    return [
      '#markup' => '
        <h2>Conductor</h2>
        <p><strong>Nombre:</strong> '.$driver['full_name'].'</p>
        <p><strong>Vehículo:</strong> '.$vehicle['brand'].' - '.$vehicle['plate'].'</p>
        <p><strong>Última ubicación:</strong> '.$vehicle['lat'].', '.$vehicle['lng'].'</p>
        <p>
          <a href="'.$update_url->toString().'" class="button button--primary">
            Actualizar ubicación
          </a>
        </p>
        <p><em>La ubicación se refresca cada 5 minutos (simulado).</em></p>
      ',
    ];
  }

  public function updateLocation() {
    $connection = Database::getConnection();

    $new_lat = 4.60 + mt_rand(-10, 10) / 1000;
    $new_lng = -74.08 + mt_rand(-10, 10) / 1000;

    $vehicle_id = $connection->select('paqueteria_vehicles', 'v')
      ->fields('v', ['id'])
      ->range(0, 1)
      ->execute()
      ->fetchField();

    $connection->update('paqueteria_vehicles')
      ->fields([
        'lat' => $new_lat,
        'lng' => $new_lng,
      ])
      ->condition('id', $vehicle_id)
      ->execute();

    $this->messenger()->addStatus('Ubicación actualizada correctamente.');

    return new RedirectResponse(
      Url::fromRoute('paqueteria_inmediata.driver_dashboard')->toString()
    );
  }

}