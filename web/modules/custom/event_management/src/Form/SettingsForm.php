<?php

namespace Drupal\event_management\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for Event Management settings.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['event_management.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'event_management_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('event_management.settings');

    $form['google_maps_api_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Google Maps API Key'),
      '#default_value' => $config->get('google_maps_api_key'),
    ];

    $form['default_latitude'] = [
      '#type' => 'number',
      '#step' => 'any',
      '#title' => $this->t('Default Map Latitude'),
      '#default_value' => $config->get('default_latitude') ?? 31.4187,
    ];

    $form['default_longitude'] = [
      '#type' => 'number',
      '#step' => 'any',
      '#title' => $this->t('Default Map Longitude'),
      '#default_value' => $config->get('default_longitude') ?? 73.0791,
    ];

    $form['default_search_radius'] = [
      '#type' => 'number',
      '#title' => $this->t('Default Search Radius (km)'),
      '#default_value' => $config->get('default_search_radius') ?? 25,
    ];

    $form['notification_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Registration Notification Email'),
      '#description' => $this->t('Where new-registration alerts are sent. Defaults to site email if empty.'),
      '#default_value' => $config->get('notification_email'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('event_management.settings')
      ->set('google_maps_api_key', $form_state->getValue('google_maps_api_key'))
      ->set('default_latitude', (float) $form_state->getValue('default_latitude'))
      ->set('default_longitude', (float) $form_state->getValue('default_longitude'))
      ->set('default_search_radius', (int) $form_state->getValue('default_search_radius'))
      ->set('notification_email', $form_state->getValue('notification_email'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
