<?php

namespace Drupal\ubc_apsc_helper\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\RoleInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Settings form for the UBC APSC helper module.
 */
class UbcApscHelperForm extends ConfigFormBase {

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a UbcApscHelperForm object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typedConfigManager
   *   The typed config manager.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   */
  public function __construct(ConfigFactoryInterface $config_factory, TypedConfigManagerInterface $typedConfigManager, EntityTypeManagerInterface $entityTypeManager) {
    parent::__construct($config_factory, $typedConfigManager);
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ubc_apsc_helper_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      'ubc_apsc_helper.settings',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    // Form constructor.
    $form = parent::buildForm($form, $form_state);

    // Default settings.
    $config = $this->config('ubc_apsc_helper.settings');

    // Additional <body> class.
    $form['external_stylesheet_body_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Additional &lt;body&gt; class'),
      '#default_value' => $config->get('ubc_apsc_helper.external_stylesheet_body_class'),
      '#description' => $this->t('Optional, include class(es) on the &lt;body&gt; tag to increase specificity. Separate multiple classes by a space.'),
    ];

    // Load external stylesheet.
    $form['external_stylesheet_load'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Load external stylesheet'),
      '#default_value' => $config->get('ubc_apsc_helper.external_stylesheet_load'),
      '#description' => $this->t('Check this box to load an external stylesheet.'),
    ];

    // External stylesheet URL.
    $form['external_stylesheet_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('External stylesheet URL'),
      '#default_value' => $config->get('ubc_apsc_helper.external_stylesheet_url'),
      '#description' => $this->t('The URL for the external stylesheet (preferably without protocol http: or https:)'),
      '#states' => [
        'required' => [
          ':input[name="external_stylesheet_load"]' => ['checked' => TRUE],
        ],
        'visible' => [
          ':input[name="external_stylesheet_load"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Cookiebot.
    $form['cookiebot_load'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Load cookiebot script'),
      '#default_value' => $config->get('ubc_apsc_helper.cookiebot_load'),
      '#description' => $this->t('Check this box to load cookiebot.'),
    ];

    $form['cookiebot_settings'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Cookiebot Settings'),
      '#states' => [
        'visible' => [
          ':input[name="cookiebot_load"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['cookiebot_settings']['cookiebot_datacbid'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Cookiebot data-cbid'),
      '#default_value' => $config->get('ubc_apsc_helper.cookiebot_datacbid'),
      '#description' => $this->t('The data-cbid for cookiebot on this domain'),
      '#states' => [
        'required' => [
          ':input[name="cookiebot_load"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // User roles selection for cookiebot.
    $roles = $this->entityTypeManager->getStorage('user_role')->loadMultiple();
    unset($roles[RoleInterface::ANONYMOUS_ID]);
    $role_names = array_map(fn(RoleInterface $role) => $role->label(), $roles);

    $form['cookiebot_settings']['cookiebot_user_roles'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Load cookiebot script for these user roles'),
      '#options' => $role_names,
      '#default_value' => $config->get('ubc_apsc_helper.cookiebot_user_roles') ?: [],
      '#description' => $this->t('Optionally load cookiebot for these user types. Cookiebot is always loaded for anonymous users.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {

    // The #states 'required' settings only apply in the browser, so enforce
    // them here as well.
    if ($form_state->getValue('external_stylesheet_load')
      && trim((string) $form_state->getValue('external_stylesheet_url')) === '') {
      $form_state->setErrorByName('external_stylesheet_url', $this->t('The external stylesheet URL is required when loading an external stylesheet.'));
    }

    if ($form_state->getValue('cookiebot_load')
      && trim((string) $form_state->getValue('cookiebot_datacbid')) === '') {
      $form_state->setErrorByName('cookiebot_datacbid', $this->t('The Cookiebot data-cbid is required when loading the Cookiebot script.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {

    $config = $this->config('ubc_apsc_helper.settings');

    // The checkboxes element returns 'role_id' => 'role_id' for selected roles
    // and 0 for unselected ones. Save only the selected role IDs as a list.
    $selected_roles = array_values(array_filter((array) $form_state->getValue('cookiebot_user_roles')));

    $config->set('ubc_apsc_helper.external_stylesheet_load', (bool) $form_state->getValue('external_stylesheet_load'));
    $config->set('ubc_apsc_helper.external_stylesheet_url', trim((string) $form_state->getValue('external_stylesheet_url')));
    $config->set('ubc_apsc_helper.external_stylesheet_body_class', trim((string) $form_state->getValue('external_stylesheet_body_class')));
    $config->set('ubc_apsc_helper.cookiebot_load', (bool) $form_state->getValue('cookiebot_load'));
    $config->set('ubc_apsc_helper.cookiebot_datacbid', trim((string) $form_state->getValue('cookiebot_datacbid')));
    $config->set('ubc_apsc_helper.cookiebot_user_roles', $selected_roles);

    $config->save();

    parent::submitForm($form, $form_state);
  }

}
