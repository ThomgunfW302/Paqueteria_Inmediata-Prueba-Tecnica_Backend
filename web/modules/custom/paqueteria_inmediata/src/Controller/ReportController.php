<?php

namespace Drupal\paqueteria_inmediata\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Database;
use Symfony\Component\HttpFoundation\Response;
use Drupal\Core\Url;

class ReportController extends ControllerBase {

  public function index() {
    $connection = Database::getConnection();
    $results = $connection->select('paqueteria_pickups_check', 'a')
      ->fields('a', [
        'tracking_code',
        'request_ip',
        'request_created',
        'response_created',
      ])
      ->orderBy('request_created', 'DESC')
      ->execute()
      ->fetchAll();

    $rows = [];
    foreach ($results as $row) {
      $rows[] = [
        'tracking_code' => $row->tracking_code,
        'request_ip' => $row->request_ip,
        'request_created' => date('Y-m-d H:i:s', $row->request_created),
        'response_created' => $row->response_created
          ? date('Y-m-d H:i:s', $row->response_created)
          : 'Pendiente',
      ];
    }

    $header = [
      'tracking_code' => $this->t('Tracking'),
      'request_ip' => $this->t('IP'),
      'request_created' => $this->t('Fecha solicitud'),
      'response_created' => $this->t('Fecha agendamiento'),
    ];
    $download_link = [
      '#type' => 'link',
      '#title' => $this->t('Descargar CSV'),
      '#url' => Url::fromRoute('paqueteria_inmediata.report_csv'),
      '#attributes' => [
        'class' => ['button', 'button--primary'],
      ],
    ];
    return [
      $download_link,
      [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $rows,
        '#empty' => $this->t('No hay registros.'),
      ],
    ];
  }
  
  public function csv() {
    $connection = Database::getConnection();
    $results = $connection->select('paqueteria_pickups_check', 'a')
      ->fields('a')
      ->orderBy('request_created', 'DESC')
      ->execute()
      ->fetchAll();
    $handle = fopen('php://temp', 'r+');
    fputcsv($handle, [
      'Tracking',
      'IP',
      'Fecha solicitud',
      'Fecha agendamiento',
      'Request payload',
      'Response payload',
    ]);
    foreach ($results as $row) {
      fputcsv($handle, [
        $row->tracking_code,
        $row->request_ip,
        date('Y-m-d H:i:s', $row->request_created),
        $row->response_created
          ? date('Y-m-d H:i:s', $row->response_created)
          : '',
        $row->request_payload,
        $row->response_payload,
      ]);
    }
    rewind($handle);
    $csv = stream_get_contents($handle);
    fclose($handle);

    $response = new Response($csv);
    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set(
      'Content-Disposition',
      'attachment; filename="paqueteria_report.csv"'
    );
    return $response;
  }
}