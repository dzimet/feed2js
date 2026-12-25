Feature: Bundled tool pages
  In order to hand visitors the build/preview/style helpers without leaking
  XSS or PHP 8 warnings
  As a maintainer
  I want every request path to render escaped, warning-free HTML

  Scenario: Build form loads clean without parameters
    When I GET the app path "build.php"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "Feed2JS Build JavaScript and Preview"
    But the response does not contain "Get Your Code Here"

  Scenario: Build form reflects the feed URL escaped
    When I GET the app path "build.php?src=%22%3E%3Cscript%3Eevil%28%29%3C%2Fscript%3E"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "&quot;&gt;&lt;script&gt;evil()"
    But the response does not contain "<script>evil()</script>"

  Scenario: Build refuses non-http schemes
    When I GET the app path "build.php?generate=1&src=javascript%3Aalert%281%29"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "not valid for"
    But the response does not contain "Get Your Code Here"

  Scenario: Build accepts uppercase scheme and generates code
    When I GET the app path "build.php?generate=1&src=HTTP%3A%2F%2Fexample.com%2Ffeed.xml"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "Get Your Code Here"
    And the response contains "feed2js.php?src=HTTP%3A%2F%2Fexample.com%2Ffeed.xml"

  Scenario: Array-valued src does not crash the builder
    When I GET the app path "build.php?generate=1&src%5B%5D=a&src%5B%5D=b"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "not valid for"

  Scenario: Preview works without the html parameter
    When I GET the app path "preview.php?src=http%3A%2F%2Fexample.com%2Ffeed.xml&num=5"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "feed2js.php?src=http%3A%2F%2Fexample.com%2Ffeed.xml&amp;chan=y&amp;num=5&amp;desc=1&amp;utf=y"

  Scenario: Preview escapes a quote-injecting target parameter
    When I GET the app path "preview.php?src=http%3A%2F%2Fexample.com%2Ffeed.xml&targ=%22%20onmouseover%3Dalert%281%29"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "targ=&quot; onmouseover"

  Scenario: Style page loads clean without parameters
    When I GET the app path "style.php"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "Feed2JS: Style a Feed"
    And the response contains "cogdogblog.com/feed/"

  Scenario: Style page escapes the feed parameter
    When I GET the app path "style.php?feed=%22%3E%3Cscript%3Eevil%28%29%3C%2Fscript%3E"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "&quot;&gt;&lt;script&gt;evil()"
    But the response does not contain "<script>evil()</script>"

  Scenario: Style preview rejects path traversal in the flavor
    When I GET the app path "style_preview.php?flavor=..%2F..%2F..%2Fetc%2Fpasswd&feed=http%3A%2F%2Fexample.com%2Ffeed.xml"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "style/basic1.css"
    But the response does not contain "root:"

  Scenario: Style preview escapes the feed parameter
    When I GET the app path "style_preview.php?feed=%22%3E%3Cscript%3Ealert%281%29%3C%2Fscript%3E&flavor=basic1"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "&quot;&gt;&lt;script&gt;alert(1)"
    But the response does not contain "<script>alert(1)</script>"

  Scenario: Modified CSS cannot break out of its style element
    When I GET the app path "style_preview.php?mod=1&flavor=basic1&feed=http%3A%2F%2Fexample.com%2Ffeed.xml&new_css=%2F*+x+*%2F+%3C%2Fstyle%3E%3Cscript%3Ealert%281%29%3C%2Fscript%3E"
    Then the response is HTML with status 200
    And the response is free of PHP diagnostics
    And the response contains "<\/style>"
    But the response does not contain "</style><script>"
