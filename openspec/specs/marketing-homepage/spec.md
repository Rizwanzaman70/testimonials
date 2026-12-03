# marketing-homepage Specification

## Purpose

Defines the marketing homepage — the public-facing landing page that replaces the framework
welcome screen. Covers the brand identity, navigation, hero, product section, sample testimonial
wall, calls to action, responsive behaviour, accessibility guarantees and the labelling of
illustrative content.

## Requirements

### Requirement: Marketing homepage replaces the framework welcome screen

The system SHALL serve a marketing homepage for the Testimonials product at the application's root
path. The homepage SHALL replace the framework's default welcome screen and SHALL NOT retain its
framework branding, its outbound links to framework documentation, or its framework marketing
links.

The homepage SHALL NOT require authentication, and SHALL NOT modify the existing home route's
path, name, or its rendering of the welcome page component.

#### Scenario: Homepage renders for a guest

- **WHEN** an unauthenticated visitor requests the application's root path
- **THEN** the response SHALL be successful and SHALL render the marketing homepage

#### Scenario: Framework welcome content is absent

- **WHEN** the marketing homepage is rendered
- **THEN** it SHALL NOT contain the framework's welcome heading, its framework logo, or its links to external framework documentation and deployment services

#### Scenario: The home route is unchanged

- **WHEN** the marketing homepage is delivered
- **THEN** the root route SHALL remain reachable under its existing name and SHALL continue to render the welcome page component

### Requirement: Brand identity

The homepage SHALL present the Testimonials brand through a warm-black and gold visual identity.
The brand SHALL be marked with a subtle sparkle icon alongside the product name, and the product
name SHALL be rendered from the application's configured name rather than a hard-coded string.

#### Scenario: Wordmark uses the configured application name

- **WHEN** the marketing homepage is rendered
- **THEN** the brand wordmark SHALL display the application's configured name

#### Scenario: Sparkle mark accompanies the wordmark

- **WHEN** the marketing homepage is rendered
- **THEN** a sparkle mark SHALL be presented adjacent to the wordmark

#### Scenario: The sparkle mark is decorative

- **WHEN** a screen reader traverses the brand area
- **THEN** the sparkle mark SHALL NOT be announced as content, and the product name SHALL be announced as the brand

#### Scenario: The application theme is unaffected

- **WHEN** the marketing homepage is rendered
- **THEN** the application's global colour tokens and the appearance of the dashboard, authentication and settings screens SHALL remain unchanged

### Requirement: Marketing identity is scoped to the homepage

The warm-black and gold identity SHALL be defined as a separate token set consumed by the
homepage alone. The application's global theme tokens SHALL NOT be repurposed, and the homepage's
appearance SHALL NOT depend on the visitor's light/dark appearance setting.

#### Scenario: The landing page renders dark in either appearance setting

- **WHEN** the homepage is rendered and the visitor's appearance setting is light
- **THEN** the homepage SHALL still render on the warm-black surface

#### Scenario: The dashboard appearance is unchanged

- **WHEN** the homepage's identity tokens are added
- **THEN** the dashboard, authentication and settings screens SHALL render exactly as they did before

### Requirement: Editorial serif hero typography

The hero heading SHALL be set in an editorial serif face, distinct from the application's sans-serif
interface face. The serif face SHALL be loaded through the application's existing font pipeline and
SHALL NOT be introduced as a new runtime dependency or a third-party runtime request.

#### Scenario: Hero heading uses the serif face

- **WHEN** the hero section is rendered
- **THEN** the main headline SHALL be styled with the application's editorial serif token

#### Scenario: The serif face is available to the build

- **WHEN** the application is built
- **THEN** the editorial serif face SHALL be resolvable as a project font without a manually added package or an externally injected script tag

### Requirement: Marketing navigation

The homepage SHALL present a navigation containing Product, Stories, Log in and Start free. Every
navigation item SHALL resolve to a real destination: either a section of the homepage itself, or an
existing application route. The homepage SHALL NOT contain a navigation item pointing at a product
surface that the application does not serve.

#### Scenario: Navigation contains the required items

- **WHEN** the marketing homepage is rendered
- **THEN** the navigation SHALL contain Product, Stories, Log in and Start free

#### Scenario: Product resolves to the product section

- **WHEN** the Product navigation item is activated
- **THEN** it SHALL move focus to the homepage's product section

#### Scenario: Stories resolves to the sample wall section

- **WHEN** the Stories navigation item is activated
- **THEN** it SHALL move focus to the homepage's sample testimonial wall section

#### Scenario: Log in resolves to the authentication route

- **WHEN** the Log in navigation item is activated
- **THEN** the visitor SHALL be taken to the application's existing login route

#### Scenario: Start free resolves to the registration route

- **WHEN** the Start free navigation item is activated
- **THEN** the visitor SHALL be taken to the application's existing registration route

#### Scenario: No navigation item points at an unserved surface

- **WHEN** the marketing homepage is rendered
- **THEN** no navigation item SHALL target a public collection page, a wall of love, an embed widget, or any other product surface that the application does not currently serve

### Requirement: Hero content

The homepage SHALL present a hero section containing, in this order: a badge reading "The trust
layer for your business"; a main headline reading "Trust, beautifully displayed."; a supporting
paragraph reading "The simplest way to collect glowing testimonials and let them quietly win over
everyone who's still deciding."; a primary call to action reading "Start collecting — free"; and a
secondary call to action reading "See a live wall".

#### Scenario: Badge is displayed

- **WHEN** the hero section is rendered
- **THEN** it SHALL display the text "The trust layer for your business"

#### Scenario: Headline is displayed

- **WHEN** the hero section is rendered
- **THEN** it SHALL display the text "Trust, beautifully displayed."

#### Scenario: The emphasised headline word is distinguished

- **WHEN** the headline is rendered
- **THEN** the word "beautifully" SHALL be styled in italics and with the brand's gold accent, distinct from the surrounding headline text

#### Scenario: Supporting paragraph is displayed

- **WHEN** the hero section is rendered
- **THEN** it SHALL display the text "The simplest way to collect glowing testimonials and let them quietly win over everyone who's still deciding."

#### Scenario: Both calls to action are displayed

- **WHEN** the hero section is rendered
- **THEN** it SHALL display a primary call to action reading "Start collecting — free" and a secondary call to action reading "See a live wall"

#### Scenario: The headline is the page's only top-level heading

- **WHEN** the marketing homepage is rendered
- **THEN** the document SHALL contain exactly one top-level heading, and it SHALL be the hero headline

#### Scenario: The hero states what is available today

- **WHEN** the hero section is rendered
- **THEN** it SHALL carry a visible statement of the product's current availability, so that the approved hero copy is not read as an announcement of a working collection flow

#### Scenario: The approved hero copy is preserved

- **WHEN** the hero section is rendered
- **THEN** the badge, the headline, the supporting paragraph and both calls to action SHALL carry exactly the text the approved design specifies, and any framing of the product's availability SHALL be added alongside them rather than by altering them

### Requirement: Hero headline emphasis

The word "beautifully" within the hero headline SHALL be distinguished from the surrounding
headline text by italic styling and the gold accent of the brand palette.

#### Scenario: The emphasised word is visually distinct

- **WHEN** the hero headline is rendered
- **THEN** the word "beautifully" SHALL be rendered in italics and in the gold accent, and SHALL be visually distinguishable from the words around it

### Requirement: Call to action destinations

The homepage's calls to action SHALL resolve to real destinations. The primary call to action
SHALL resolve to the application's registration route for a guest, and to the application's
dashboard route for an authenticated visitor. The secondary call to action SHALL resolve to the
homepage's sample testimonial wall section.

#### Scenario: Primary call to action starts registration for a guest

- **WHEN** a guest activates "Start collecting — free"
- **THEN** the visitor SHALL be taken to the application's existing registration route

#### Scenario: Primary call to action opens the dashboard for an authenticated visitor

- **WHEN** an authenticated visitor activates "Start collecting — free"
- **THEN** the visitor SHALL be taken to the application's existing dashboard route

#### Scenario: Secondary call to action reveals the sample wall

- **WHEN** "See a live wall" is activated
- **THEN** the visitor SHALL be moved to the homepage's sample testimonial wall section

### Requirement: Product section

The homepage SHALL contain a product section describing the product's collect, curate and publish
flow in terms the implemented product supports. The section SHALL exist as a genuine, substantive
destination for the Product navigation item, and SHALL NOT consist of placeholder content.

#### Scenario: Product section is present

- **WHEN** the marketing homepage is rendered
- **THEN** it SHALL contain a product section describing the collect, curate and publish flow

#### Scenario: Product section is addressable

- **WHEN** the product section is referenced as a fragment target
- **THEN** the browser SHALL be able to move to it and place keyboard focus within it

#### Scenario: Unbuilt surfaces are not advertised as live

- **WHEN** the marketing homepage is rendered
- **THEN** the copy SHALL NOT read as though the collection page, the inbox, the Wall of Love or the embed widget can already be used

#### Scenario: The section states what is available today

- **WHEN** the product section is rendered
- **THEN** it SHALL carry a visible statement of what is and is not yet available

#### Scenario: Designed behaviour is described prospectively

- **WHEN** the product section describes the collect, curate and publish flow
- **THEN** it SHALL describe that behaviour in terms the implemented product supports, and SHALL NOT assert that the underlying surfaces are already serving

### Requirement: Sample testimonial wall

The homepage SHALL contain a sample testimonial wall section presenting three sample testimonial
cards, elegantly arranged with subtle static rotational offsets. The cards SHALL be presented in a
visibly composed arrangement rather than as a uniform grid, and the rotational offsets SHALL be
deterministic rather than randomised.

The sample wall SHALL be rendered from the same testimonial card presentation the product uses, so
that what a visitor sees reflects the product's actual card design.

#### Scenario: Three sample cards are presented

- **WHEN** the sample testimonial wall is rendered
- **THEN** it SHALL present exactly three testimonial cards

#### Scenario: Cards carry a composed arrangement

- **WHEN** the sample testimonial wall is rendered
- **THEN** the three cards SHALL each carry a rotational offset, and the offsets SHALL differ between cards

#### Scenario: The arrangement is deterministic

- **WHEN** the sample testimonial wall is rendered on two separate occasions
- **THEN** each card SHALL carry the same rotational offset on both occasions

#### Scenario: The wall uses the product's card presentation

- **WHEN** a sample testimonial card is rendered
- **THEN** it SHALL be rendered by the product's testimonial card component, and SHALL NOT be an image or a hand-built approximation

### Requirement: Illustrative content labelling

The sample testimonials SHALL be clearly identified as illustrative content and SHALL NOT be
presented as real customer submissions. The disclosure SHALL be visible body text positioned
adjacent to the sample cards, SHALL be rendered in the document as real text rather than as a
tooltip, a pseudo-element or an image, and SHALL meet the accessibility contrast requirement.

#### Scenario: The wall carries a visible disclosure

- **WHEN** the sample testimonial wall is rendered
- **THEN** it SHALL display text identifying the testimonials shown as illustrative examples that are not real customer submissions

#### Scenario: The disclosure is real text

- **WHEN** the sample testimonial wall is rendered
- **THEN** the disclosure SHALL be present in the document's text content and SHALL NOT be conveyed only through an image, a pseudo-element or an attribute value

#### Scenario: The disclosure is discoverable to assistive technology

- **WHEN** a screen reader traverses the sample testimonial wall
- **THEN** the disclosure SHALL be announced

#### Scenario: The wall is labelled before the samples are read

- **WHEN** the sample testimonial wall is rendered
- **THEN** a label identifying the section as illustrative SHALL precede the first sample quote in the document order

#### Scenario: Each sample card carries its own marker

- **WHEN** the sample testimonial wall is rendered
- **THEN** every sample card SHALL carry a visible marker identifying it as a sample

#### Scenario: The disclosure states that the quoted people are fictional

- **WHEN** the sample testimonial wall is rendered
- **THEN** the disclosure SHALL state that the people quoted, their roles and their companies are fictional

### Requirement: Illustrative content is not stored as product data

The sample testimonials SHALL NOT be persisted as testimonial records, and SHALL NOT be created by
a migration, seeder, factory or any other write to the product's data. The sample content SHALL
exist only in the presentation layer.

#### Scenario: The homepage introduces no records

- **WHEN** the marketing homepage is rendered
- **THEN** no testimonial record SHALL be created, and no change SHALL be made to the product's data

#### Scenario: The change adds no schema

- **WHEN** the marketing homepage capability is delivered
- **THEN** no migration SHALL be added or altered, and no existing table SHALL gain or lose a column

### Requirement: Responsive layout

The homepage SHALL present a usable layout at desktop, tablet and mobile viewport widths. The
sample wall's rotational offsets SHALL be removed at narrow widths, and the navigation and calls to
action SHALL remain operable without horizontal scrolling.

#### Scenario: Desktop layout

- **WHEN** the homepage is viewed at a desktop viewport width
- **THEN** the hero, product section and sample wall SHALL be presented in their full arrangement with the card rotational offsets applied

#### Scenario: Tablet layout

- **WHEN** the homepage is viewed at a tablet viewport width
- **THEN** the hero, product section and sample wall SHALL remain readable and operable, and the content SHALL not overflow the viewport horizontally

#### Scenario: Mobile layout

- **WHEN** the homepage is viewed at a mobile viewport width
- **THEN** the content SHALL reflow to a single column, the card rotational offsets SHALL be removed, and no element SHALL require horizontal scrolling to use

#### Scenario: Content does not overflow

- **WHEN** the homepage is viewed at any of the three supported viewport widths
- **THEN** the document's scroll width SHALL NOT exceed the viewport width

### Requirement: Accessibility of the marketing homepage

The homepage SHALL meet WCAG 2.1 level AA for the contrast, focus visibility and keyboard operation
of its content. Interactive elements SHALL be reachable by keyboard, SHALL expose a visible focus
indicator, and SHALL be operable with the keyboard alone. The page SHALL expose a main landmark,
SHALL maintain a logical heading hierarchy, and SHALL provide accessible names for its landmark
regions.

#### Scenario: Interactive elements are reachable by keyboard

- **WHEN** a visitor traverses the homepage using the keyboard alone
- **THEN** every navigation item, call to action and link SHALL be reachable and operable in a logical order

#### Scenario: Focus is visible

- **WHEN** any interactive element on the homepage holds keyboard focus
- **THEN** it SHALL display a visible focus indicator against the warm-black surface

#### Scenario: The page exposes a main landmark

- **WHEN** the homepage is rendered
- **THEN** it SHALL contain a main landmark containing the hero, the product section and the sample wall

#### Scenario: The navigation is named

- **WHEN** the homepage is rendered
- **THEN** the navigation landmark SHALL have an accessible name

#### Scenario: Headings form a logical hierarchy

- **WHEN** the homepage is rendered
- **THEN** the heading levels SHALL descend from the single top-level heading without skipping a level

### Requirement: Text contrast on the warm-black surface

The gold accent and the body text of the homepage SHALL contrast against the warm-black surface at
a ratio of at least 4.5:1 for body-sized text and at least 3:1 for large text.

#### Scenario: Text contrast meets AA

- **WHEN** the homepage's body text and gold accent are measured against the warm-black surface
- **THEN** body-sized text SHALL reach a contrast ratio of at least 4.5:1 and large text at least 3:1

### Requirement: Restrained motion

The homepage's animation SHALL be restrained, and SHALL be limited to a single, non-repeating
entrance. The card rotational offsets SHALL be static compositions rather than continuous motion.
When the visitor's system requests reduced motion, the homepage's entrance animation SHALL NOT be
applied.

#### Scenario: Entrance animation is applied by default

- **WHEN** the homepage is rendered without a reduced-motion preference
- **THEN** the hero content SHALL enter with a single restrained animation that does not repeat

#### Scenario: Reduced motion suppresses the animation

- **WHEN** the visitor's system requests reduced motion
- **THEN** the homepage's entrance animation SHALL NOT be applied and the content SHALL be rendered in its final state

#### Scenario: The rotation is not animated

- **WHEN** the sample wall is displayed
- **THEN** the cards' rotational offsets SHALL remain constant over time and SHALL NOT move or oscillate

### Requirement: Authentication state is reflected in the navigation

The homepage SHALL adapt its authentication-related navigation and primary call to action to the
visitor's authentication state. An authenticated visitor SHALL NOT be offered a "Log in" link, and
SHALL be offered a link to the application's dashboard.

#### Scenario: Guest sees the authentication pair

- **WHEN** an unauthenticated visitor views the homepage
- **THEN** the navigation SHALL offer Log in and Start free

#### Scenario: Authenticated visitor sees the dashboard link

- **WHEN** an authenticated visitor views the homepage
- **THEN** the navigation SHALL offer a link to the dashboard and SHALL NOT offer a Log in link

### Requirement: The marketing homepage's rendered markup is testable

The homepage's rendered output SHALL be verifiable by an automated test that runs in the project's
continuous integration environment. The mechanism SHALL render the same page component the
application serves, and SHALL NOT rely on the application's HTTP response carrying rendered HTML.

#### Scenario: The rendered markup can be asserted on

- **WHEN** the marketing homepage's rendered markup is produced for a test
- **THEN** it SHALL contain the same copy, navigation destinations and disclosures that the
  application serves to a browser

#### Scenario: The renderer is independent of the working directory

- **WHEN** the rendering mechanism is invoked from a directory other than the project root
- **THEN** it SHALL still locate the project's build configuration and run to completion

#### Scenario: The renderer uses only declared dependencies

- **WHEN** the rendering mechanism runs in a clean checkout with the project's dependencies
  installed
- **THEN** it SHALL run without requiring any globally installed package, temporary helper
  dependency or absolute path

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
