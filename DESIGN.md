# Public landing page
Scope: views/website/home.php only; internal admin pages keep their existing visual system.

Cream and red branding retained by explicit user preference. Warm cream #faf5eb, red #b82b22, ink #29251f. DM Sans for interface and headings, editorial serif italics for selected heading emphasis. Equal content edges, generous section separation, modest 6–12px control and product frame corners.

Show the product through an illustrative checkout UI populated by published catalog items. Never present sample revenue or invented testimonials as proof. Request a demo is the primary action. Semantic navigation, visible focus states, reduced-motion support and readable mobile layouts are required. Motion is limited to a single preview entrance and pointer feedback; content remains visible without JavaScript.


## Landing refinement — 6 November 2026
User-directed composition: cinematic category-first hero with inline catalog photo; gapless bento with actual workflow fragments; GSAP pinned workflow story (desktop only), horizontal FAQ accordion, large red demo CTA. User explicitly requests pinning and bento; these take precedence over skill defaults. No fabricated testimonials. All story content is product workflow, not endorsements.

Progressive enhancement: all stories visible without scripting and with reduced motion; mobile stories stack naturally. FAQ uses native details/summary and keyboard activation. Demo labels are consistent. Header/footer and primary routes remain intact. Public catalog assets only. Verification uses the available browser automation interface; Taste's separate headless-browser runner is not used because browser control must use the supported computer-use tool.
