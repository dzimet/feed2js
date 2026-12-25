Feature: Hostile feed content stays contained
  Because a feed URL from anywhere is third-party input
  Feed content must never turn the embedding page into a victim

  Scenario: javascript item links cannot be clicked
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>https://mal.example.test/</link><description>d</description>
    <item><title>Click me</title><link>javascript:alert(document.cookie)</link></item>
    </channel></rss>
    """
    When I request the widget
    Then the response is JavaScript
    And the connection is confirmed
    And the response contains "Click me"
    But no href uses the "javascript" scheme

  Scenario: data uri item links are dropped
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>https://mal.example.test/</link><description>d</description>
    <item><title>Data item</title><link>data:text/html,&lt;script&gt;alert(1)&lt;/script&gt;</link></item>
    </channel></rss>
    """
    When I request the widget
    Then the connection is confirmed
    And the response contains "Data item"
    But no href uses the "data" scheme

  Scenario: malicious guids are dropped when there is no safe link
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>https://mal.example.test/</link><description>d</description>
    <item><title>Guid item</title><guid>javascript:alert(1)</guid></item>
    </channel></rss>
    """
    When I request the widget
    Then the connection is confirmed
    And the response contains "Guid item"
    But no href uses the "javascript" scheme

  Scenario: javascript channel links neutralize the header anchor
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>javascript:alert(document.domain)</link><description>d</description>
    <item><title>Fine item</title><link>https://mal.example.test/1</link></item>
    </channel></rss>
    """
    When I request the widget with:
      | chan | y |
    Then the connection is confirmed
    And the response contains exactly:
      | href="" |
    But no href uses the "javascript" scheme

  Scenario: atom entries cannot smuggle script urls
    Given an inline feed:
    """
    <feed xmlns="http://www.w3.org/2005/Atom"><title>AJ</title><link href="https://aj.example.test/"/><id>u</id><updated>2025-01-01T00:00:00Z</updated>
    <entry><title>Evil entry</title><link href="javascript:alert(1)"/><id>urn:e:1</id><updated>2025-01-01T00:00:00Z</updated></entry>
    </feed>
    """
    When I request the widget
    Then the connection is confirmed
    And the response contains "Evil entry"
    But no href uses the "javascript" scheme

  Scenario: closing script tags in titles cannot break out of the host block
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>https://mal.example.test/</link><description>d</description>
    <item><title>Bye &lt;/script&gt;&lt;script&gt;alert(1)&lt;/script&gt;</title><link>https://mal.example.test/1</link></item>
    </channel></rss>
    """
    When I request the widget
    Then the response is JavaScript
    And the connection is confirmed
    And the output is free of raw closing script tags

  Scenario: quoting in titles survives escaping without truncating the item
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>https://mal.example.test/</link><description>d</description>
    <item><title>O'Brien says "hi" back\slash</title><link>https://mal.example.test/2</link></item>
    </channel></rss>
    """
    When I request the widget
    Then the connection is confirmed
    And the response contains exactly:
      | O\'Brien says \"hi\" back\\\\slash |

  Scenario: empty items render as inert list entries
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>https://mal.example.test/</link><description>d</description>
    <item/>
    <item><title>   </title></item>
    </channel></rss>
    """
    When I request the widget
    Then the response is JavaScript
    And the connection is confirmed
    And at least 2 items are rendered

  Scenario: description cdata trickery renders as text
    Given an inline feed:
    """
    <rss version="2.0"><channel><title>Mal</title><link>https://mal.example.test/</link><description>d</description>
    <item><title>Cdata</title><link>https://mal.example.test/3</link><description><![CDATA[ends ]]]]><![CDATA[> safely]]></description></item>
    </channel></rss>
    """
    When I request the widget with:
      | desc | 1 |
    Then the connection is confirmed
    And the response contains "ends ]]> safely"
