Feature: Degenerate feeds fail gracefully
  So an upstream outage never whites out a page
  When a feed disappears, corrupts, or stops being a feed
  The widget should emit valid JavaScript and a human-readable error

  Scenario Outline: non-XML and non-feed responses degrade to an error
    Given a feed named "<feed>"
    When I request the widget
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported

    Examples:
      | feed            |
      | broken.xml      |
      | html.xml        |
      | svg.xml         |
      | atom_badns.xml  |
      | empty.xml       |
      | binary.xml      |
      | broken.xml      |

  Scenario Outline: feed servers misbehaving with HTTP status codes
    Given the feed endpoint "<path>"
    When I request the widget
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported

    Examples:
      | path            |
      | /status/404     |
      | /status/500     |
      | /status/403     |
      | /does-not-exist |

  Scenario: a dead host degrades to an error
    Given the raw feed url "http://127.0.0.1:1/feed.xml"
    When I request the widget
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported

  Scenario: an endless redirect loop does not hang the page
    Given a feed named "redirect-loop.xml"
    When I request the widget
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported

  Scenario: external entity attempts are never expanded
    Given a feed named "xxe.xml"
    When I request the widget
    Then the response is JavaScript
    And the response does not contain "root:"
    And the connection is confirmed

  Scenario: entity-expansion bombs are rejected, not exploded
    Given a feed named "billion.xml"
    When I request the widget
    Then the response is JavaScript
    And the response does not contain "aaaaaaaaaa"
    And the connection is not confirmed and an error is reported

  Scenario: exotic encodings either render or degrade gracefully
    Given a feed named "utf16.xml"
    When I request the widget
    Then the response is JavaScript
    And the connection is confirmed or a graceful error is reported
