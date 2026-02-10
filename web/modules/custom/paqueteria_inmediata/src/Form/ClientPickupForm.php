<?php

namespace Drupal\paqueteria_inmediata\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Database;
use Drupal\Core\Url;

class ClientPickupForm extends FormBase {

  public function getFormId() {
    return 'paqueteria_client_pickup_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state) {

    $form['address'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Dirección de recogida'),
      '#required' => TRUE,
    ];

    $form['lat'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Latitud'),
      '#required' => TRUE,
    ];

    $form['lng'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Longitud'),
      '#required' => TRUE,
    ];

    $form['sender_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Nombre de quien entrega'),
      '#required' => TRUE,
    ];

    $form['office'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Oficina destino'),
      '#required' => TRUE,
    ];

    $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Solicitar recogida'),
        '#submit' => ['::submitForm'],
    ];

    $form['divider'] = [
      '#markup' => '<hr>',
    ];

    $form['tracking_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('¿Ya tienes un código de seguimiento?'),
    ];

    $form['actions']['check'] = [
        '#type' => 'submit',
        '#value' => $this->t('Consultar seguimiento'),
        '#submit' => ['::checkTracking'],
        '#limit_validation_errors' => [['tracking_code']],
    ];

    $form['navigation'] = [
        '#type' => 'container',
        '#attributes' => [
            'style' => 'margin-top:40px; display:flex; gap:15px;',
        ],
    ];

    $form['navigation']['reports'] = [
        '#type' => 'link',
        '#title' => $this->t('Reportes'),
        '#url' => Url::fromRoute('paqueteria_inmediata.report'),
        '#attributes' => [
            'class' => ['button'],
        ],
    ];

    $form['navigation']['driver_dashboard'] = [
        '#type' => 'link',
        '#title' => $this->t('Dashboard conductores'),
        '#url' => Url::fromRoute('paqueteria_inmediata.driver_dashboard'),
        '#attributes' => [
            'class' => ['button'],
        ],
    ];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $tracking_code = 'PKG-' . strtoupper(substr(md5(uniqid()), 0, 8));

    $connection = Database::getConnection();

    $connection->insert('paqueteria_pickups')
      ->fields([
        'tracking_code' => $tracking_code,
        'address' => $form_state->getValue('address'),
        'lat' => $form_state->getValue('lat'),
        'lng' => $form_state->getValue('lng'),
        'sender_name' => $form_state->getValue('sender_name'),
        'office' => $form_state->getValue('office'),
        'callback_url' => 'N/A',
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

$response_payload = [
  'pickup_date' => date('d/m/Y', strtotime('+1 day')),
  'pickup_time' => date('H:i', strtotime('+2 hours')),
  'vehicle' => [
    'brand' => $vehicle['brand'],
    'type' => $vehicle['type'],
    'plate' => $vehicle['plate'],
  ],
  'driver' => [
    'full_name' => $driver['full_name'],
  ],
];

$connection->insert('paqueteria_pickups_check')
  ->fields([
    'tracking_code' => $tracking_code,
    'request_ip' => \Drupal::request()->getClientIp(),
    'request_payload' => json_encode($form_state->getValues()),
    'request_created' => time(),
    'response_payload' => json_encode($response_payload),
    'response_created' => time(),
  ])
  ->execute();
    $this->messenger()->addStatus(
      $this->t('Tu código de seguimiento es: @code', ['@code' => $tracking_code])
    );

    $form_state->setRedirect(
      'paqueteria_inmediata.client_status',
      ['tracking_code' => $tracking_code]
    );
  }

  public function checkTracking(array &$form, FormStateInterface $form_state) {
    $tracking_code = $form_state->getValue('tracking_code');

    if (empty($tracking_code)) {
      $this->messenger()->addError(
        $this->t('Debes ingresar un código de seguimiento.')
      );
      return;
    }

    $form_state->setRedirect(
      'paqueteria_inmediata.client_status',
      ['tracking_code' => $tracking_code]
    );
  }
}