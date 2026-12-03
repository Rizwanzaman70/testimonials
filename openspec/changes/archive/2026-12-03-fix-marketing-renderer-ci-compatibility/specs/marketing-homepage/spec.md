# Spec Delta

## Purpose

Defines the marketing homepage's rendered-markup verification mechanism — the server-side
renderer that produces the homepage's HTML for the feature test to assert on, and the
constraints that keep it working in a continuous integration environment.

## ADDED Requirements

### Requirement: The rendering mechanism runs in a continuous integration environment

The rendering mechanism SHALL run in an environment in which continuous integration variables
are set. It SHALL achieve this without disabling the framework's environment safety checks, and
without altering the environment in which those checks apply to the commands they protect.

The rendering mechanism SHALL NOT bind a port, serve hot-module-replacement clients, or write the
development hot file.

#### Scenario: The renderer runs in a continuous integration environment

- **WHEN** the rendering mechanism runs with the continuous integration environment variable set
- **THEN** it SHALL render the homepage and exit successfully, without aborting on a framework
  environment check

#### Scenario: The framework's environment checks remain in force

- **WHEN** the framework's development asset server is started in a continuous integration
  environment
- **THEN** it SHALL still refuse to start, and the rendering mechanism SHALL NOT cause that
  check to be relaxed for any other command

#### Scenario: The renderer renders the live page component

- **WHEN** the marketing homepage's component is changed
- **THEN** the markup produced by the rendering mechanism SHALL reflect that change

#### Scenario: The renderer leaves nothing behind

- **WHEN** the rendering mechanism completes
- **THEN** it SHALL leave no running server, no development hot file and no tracked change
  behind
