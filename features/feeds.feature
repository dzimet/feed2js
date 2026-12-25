Feature: Feed rendering
  In order to embed feeds in pages that predate fetch()
  As a page author using the classic script tag
  I want feed2js.php to render every mainstream feed format

  Scenario Outline: well-formed feeds render their items
    Given a feed named "<feed>"
    When I request the widget
    Then the response is JavaScript
    And the connection is confirmed
    And the response contains "<needle>"

    Examples:
      | feed        | needle                |
      | rss2.xml    | Second item           |
      | atom10.xml  | Atom entry one        |
      | atom03.xml  | Legacy entry          |
      | rdf.xml     | RDF item one          |
      | single.xml  | Only item             |
      | noitems.xml | rss-items             |
      | slow.xml    | Second item           |
      | redirect.xml| Second item           |
      | latin1.xml  | Einträge              |

  Scenario: huge feeds honor the default item cap
    Given a feed named "huge.xml"
    When I request the widget
    Then the connection is confirmed
    And the response contains "Item 99</a>"
    But the response does not contain "Item 120"
    And at most 100 items are rendered

  Scenario: options flow through the query string
    Given a feed named "rss2.xml"
    When I request the widget with:
      | chan | y |
      | au   | y |
      | date | y |
      | pc   | y |
      | css  | dark |
    Then the connection is confirmed
    And the response contains "rss-box-dark"
    And the response contains "The Example Feed</a>"
    And the response contains "(Alice Example)"
    And the response contains "Mon, 15 Dec 2025 10:20:30 +0000"
    And the response contains "ep1.ogg"
