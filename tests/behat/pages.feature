@local @local_activeguard
Feature: Health check and security log
  In order to know how well my site is protected
  As an administrator
  I see its state and what was changed

  Background:
    # The test site loses the key file of its data folder, so the plugin has to create a new key.
    Given the following config values are set as admin:
      | storedkey |  | local_activeguard |
    And the following "users" exist:
      | username | firstname | lastname |
      | sara     | Sara      | Example  |
      | mona     | Mona      | Manager  |
    And the following "roles" exist:
      | shortname | name    | archetype |
      | auditor   | Auditor |           |
    And the following "role capabilities" exist:
      | role    | local/activeguard:viewhealth |
      | auditor | allow                        |

  Scenario: An administrator looks at the health check and sees a role that was given
    Given the following "system role assigns" exist:
      | user | role    | contextlevel | reference |
      | sara | auditor | System       |           |
    When I log in as "admin"
    And I navigate to "Security > Active Guard: dashboard" in site administration
    Then I should see "Emergency switch"
    And I should see "Password guessing"
    And I should not see "This check could not be run"
    And I should see "What to do next"
    When I click on "Warning or critical, last 24 hours" "link"
    Then I should see "Role given for the whole site"
    And I should see "auditor"
    And I should see "Sara Example"
    When I set the field "Name of a person" to "Nobody"
    And I press "Show entries"
    Then I should see "There are no entries for this choice"
    When I set the field "Name of a person" to "Sara"
    And I press "Show entries"
    Then I should see "About: Sara Example"
    When I navigate to "Plugins > Local plugins > Active Guard" in site administration
    Then I should see "Record security events"

  Scenario: Somebody with only the first right sees the health check, but not the log
    Given the following "system role assigns" exist:
      | user | role    | contextlevel | reference |
      | sara | auditor | System       |           |
    When I log in as "sara"
    And I visit "/local/activeguard/status.php"
    Then I should see "Emergency switch"
    And I should not see "Critical, last 24 hours"

  Scenario: An administrator chooses a profile, changes one control and ends a lockdown
    Given I log in as "admin"
    And I navigate to "Security > Active Guard: controls" in site administration
    When I press "Choose: Balanced"
    Then I should see "these controls cannot act yet: Approved administrators only"
    And the field "Protection in the browser" matches value "Enforce"
    And the field "Internal network" matches value "Observe"
    When I set the field "Internal network" to "Off"
    And I press "Save changes"
    Then I should see "Changes saved"
    And I should see "Single controls were changed"
    When I press "Choose: Emergency lockdown"
    Then I should see "these controls cannot act yet: Only through the proxy, Approved administrators only, Only from known networks, Decoys"
    And the field "Close the entrance" matches value "Enforce"
    When I press "End the lockdown"
    Then the field "Internal network" matches value "Off"
    And the field "Close the entrance" matches value "Observe"

  Scenario: An administrator removes a key from a text and accepts another one
    Given the following "courses" exist:
      | fullname  | shortname |
      | Chemistry | C1        |
    And the following "activities" exist:
      | activity | course | name         | content                                   |
      | page     | C1     | Instructions | Login, password: Zx9Kq2Lm7Rt4Wv8Np3Bc6Hd1 |
      | page     | C1     | Example      | Sample, token = Qw8Er5Ty2Ui9Op3As6Df1Gh4Z |
    And I log in as "admin"
    When I navigate to "Security > Active Guard: findings" in site administration
    Then I should see "Findings: 2"
    And I should not see "Zx9Kq2Lm7Rt4Wv8Np3Bc6Hd1"
    When I press "It may stay"
    Then I should see "Findings: 1"
    When I press "Remove from the text"
    Then I should see "Zx9K…d1"
    When I press "Remove from the text"
    Then I should see "Findings: 0"
    When I set the field "State" to "Accepted"
    And I press "Show findings"
    Then I should see "Possible password or key"
    And I should see "Example"

  Scenario: A manager seals the grades of a course and sees a later change
    Given the following "courses" exist:
      | fullname  | shortname |
      | Chemistry | C1        |
    And the following "course enrolments" exist:
      | user | course | role    |
      | mona | C1     | manager |
      | sara | C1     | student |
    And the following "grade items" exist:
      | itemname   | course |
      | Final exam | C1     |
    And the following "grade grades" exist:
      | gradeitem  | user | grade |
      | Final exam | sara | 55    |
    When I am on the "C1" "Course" page logged in as "mona"
    And I navigate to "Seals of grades" in current page administration
    And I press "Seal all grades of this course"
    Then I should see "Not changed, grades: 1"
    Given the following "grade grades" exist:
      | gradeitem  | user | grade |
      | Final exam | sara | 80    |
    When I press "Check now"
    Then I should see "Changed, noticed on"
    When I press "Seal again"
    Then I should see "This accepts all grades as they are now"
    When I press "Continue"
    Then I should not see "Changed, noticed on"

  @javascript
  Scenario: A changed login page does not send the password to another server
    Given the following config values are set as admin:
      | mode_loginpage | 2 | local_activeguard |
    And I visit "/login/index.php"
    And foreign code adds a script of "code.example.com" to the page
    And foreign code sends the login form to "collect.example.com"
    When I set the field "Username" to "sara"
    And I set the field "Password" to "sara"
    And I press "Log in"
    Then I should see "It was not sent"
    When I log in as "admin"
    And I visit "/local/activeguard/ledger.php?level=all"
    And I click on "2 times" "text"
    Then I should see "code.example.com"
    And I should see "collect.example.com"

  @javascript @accessibility
  Scenario: Both pages can be read by everybody
    Given the following "system role assigns" exist:
      | user | role    | contextlevel | reference |
      | mona | manager | System       |           |
    And I log in as "admin"
    When I visit "/local/activeguard/status.php"
    Then the ".local-activeguard-health" "css_element" should meet accessibility standards
    When I visit "/local/activeguard/ledger.php"
    And I should see "Role given for the whole site"
    Then the ".local-activeguard-ledger" "css_element" should meet accessibility standards
    When I visit "/local/activeguard/controls.php"
    And I click on "Edge of the site and its settings" "text"
    Then the ".local-activeguard-controls" "css_element" should meet accessibility standards
    When I visit "/local/activeguard/findings.php"
    Then the ".local-activeguard-findings" "css_element" should meet accessibility standards
    When I navigate to "Security > Active Guard: report" in site administration
    Then I should see "It names nobody"
    And the ".local-activeguard-report" "css_element" should meet accessibility standards
