Feature: Hostile and malformed requests
  feed2js.php is an open endpoint on a web server
  Whatever arrives in the query string must produce valid JavaScript

  Scenario: missing src falls back to the nosource notice
    When I request the widget with the raw query ""
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported
    And the response contains "nosource.php"

  Scenario: empty src produces an error
    When I request the widget with the raw query "src="
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported

  Scenario Outline: only http(s) feed urls are fetched
    When I request the widget with the raw query "src=<url>"
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported
    And the response does not contain "root:"

    Examples:
      | url                        |
      | file:///etc/passwd         |
      | data:text/html,hi          |
      | javascript:alert(1)        |
      | ftp://127.0.0.1/feed.xml   |
      | //127.0.0.1/feed.xml       |
      | http://                    |

  Scenario: scheme case does not matter
    When I request the widget with the raw query "src=HTTP://127.0.0.1:FEEDPORT/rss2.xml"
    Then the response is JavaScript
    And the connection is confirmed
    And the response contains "Second item"

  Scenario: array-shaped query parameters do not crash the widget
    When I request the widget with the raw query "src[]=http://127.0.0.1:1/x&num[]=2&chan[]=y"
    Then the response is JavaScript
    And the connection is not confirmed and an error is reported

  Scenario: repeated src parameters take the last value
    When I request the widget with the raw query "src=http://127.0.0.1:FEEDPORT/broken.xml&src=http://127.0.0.1:FEEDPORT/rss2.xml"
    Then the response is JavaScript
    And the connection is confirmed

  Scenario: css parameter cannot inject markup
    Given a feed named "rss2.xml"
    When I request the widget with:
      | css | '"><script>alert(1)</script> |
    Then the connection is confirmed
    But the response does not contain "<script>"
    And the response contains "rss-box-scriptalert1script"

  Scenario: targ parameter cannot inject attributes
    Given a feed named "rss2.xml"
    When I request the widget with:
      | targ | x" onerror="alert(1) |
    Then the connection is confirmed
    And the response contains exactly:
      | target="xonerroralert1" |

  Scenario: negative num keeps the legacy drop-last behavior
    Given a feed named "rss2.xml"
    When I request the widget with:
      | num | -1 |
    Then the connection is confirmed
    And the response contains "Second item"
    But the response does not contain "Titleless item"

  Scenario: junk desc values degrade to no descriptions
    Given a feed named "rss2.xml"
    When I request the widget with:
      | desc | nonsense |
    Then the connection is confirmed
    But the response does not contain "long enough"

  Scenario: absurd tz falls back to feed-native dates
    Given a feed named "rss2.xml"
    When I request the widget with:
      | date | y |
      | tz   | 999 |
    Then the connection is confirmed
    And the response contains "Mon, 15 Dec 2025 10:20:30 +0000"

  Scenario: huge num renders every item
    Given a feed named "rss2.xml"
    When I request the widget with:
      | num | 999999 |
    Then the connection is confirmed
    And at least 3 items are rendered
