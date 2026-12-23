<?php

namespace Drupal\server_migrate_wp\EventSubscriber;

use Drupal\Core\Cache\CacheableRedirectResponse;
use Drupal\Core\Path\PathMatcherInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Class ResponseSubscriber dynamically redirects nodes.
 *
 * @package Drupal\server_migrate_wp
 */
class ResponseSubscriber implements EventSubscriberInterface {

  /**
   * The path matcher service.
   *
   * @var \Drupal\Core\Path\PathMatcherInterface
   */
  protected $pathMatcher;

  /**
   * Constructor.
   */
  public function __construct(
    PathMatcherInterface $path_matcher,
  ) {
    $this->pathMatcher = $path_matcher;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    $events['kernel.response'] = ['handle'];

    return $events;
  }

  /**
   * This method is called whenever the kernel.response event is
   * dispatched.
   *
   * @param GetResponseEvent $event
   */
  public function handle(ResponseEvent $event) {
    /** @var \Symfony\Component\HttpFoundation\Request $request */
    $request = $event->getRequest();

    if (!$this->redirectApplies($request)) {
      return;
    }

    $wp_post_id = $request->query->get('p');

    $url = $this->getRedirectUrl($wp_post_id);

    if (empty($url)) {
      return;
    }

    $response = new CacheableRedirectResponse($url);
    $response->addCacheableDependency([
      'cache_contexts' => [
        'url.query_args:p',
      ],
    ]);

    $event->setResponse($response);
  }

  /**
   * Determines whether we should send a RedirectResponse for this request.
   */
  protected function redirectApplies($request) {
    if (
     $this->pathMatcher->isFrontPage()
     && $request->query->has('p')
     && is_numeric($request->query->get('p'))
    ) {
      return TRUE;
    }

    return FALSE;
  }

  /**
   * Returns the redirect URL for the given wp_post_id.
   *
   * @param int $wp_post_id
   *   The wp_post_id to look up.
   *
   * @return string|false
   *   The redirect URL, or false if not found.
   */
  protected function getRedirectUrl($wp_post_id) {
    $url = FALSE;

    $nids = \Drupal::entityQuery('node')
      ->condition('type', 'news')
      ->condition('field_wp_post_id', $wp_post_id)
      ->accessCheck(TRUE)
      ->execute();

    if ($nids) {
      $nid = reset($nids);
      $url = '/node/' . $nid;
    }

    return $url;
  }

}
