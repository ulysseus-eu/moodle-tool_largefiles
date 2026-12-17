@tool @tool_largefiles
Feature: View the large files report
  In order to free disk space
  As an administrator
  I need to see the largest files of the site

  Scenario: An administrator opens the large files report
    Given I log in as "admin"
    When I navigate to "Reports > Large files" in site administration
    Then I should see "Large files"
    And I should see "Nothing to display"
