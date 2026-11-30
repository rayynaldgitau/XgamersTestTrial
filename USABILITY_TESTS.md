# Usability Tests — Beginner PC Builder

Target audience: First-time PC buyer who does not know what internal parts do.
Reading level target: Grade 6–8, plain everyday language.

---

## Task 1: Build a computer for your sister who studies
**Goal:** Pick a suitable build on Step 1 without knowing hardware specs.
1. Open `pc-builder.php` (Step 1 of 8).
2. Read the question: *"What will you mainly use this PC for?"*
3. Select **Everyday and study** and **Under Ksh 110,000**.
4. Review **Our suggested build** (*Everyday & Starter Build*, Ksh 109,900).
5. Click **Use this build** to jump straight to Review (Step 8 of 8).
6. **Check:** No jargon required, total is clear in Ksh, reassurance message (*"Our team will check this build for you before you pay."*) is visible, and **Send my build on WhatsApp** is the clear main button.

## Task 2: Find out what RAM is
**Goal:** Understand what Memory (RAM) does before choosing.
1. From Step 1, click **Customise step by step** and advance to Step 4 of 8 (**Choose Memory (RAM)**).
2. Read the top sentence: *"Memory (RAM) is the desk space your computer works on. More space means more things open at once."*
3. Click or press Enter on **What's this?**.
4. **Check:** Plain-language explanation opens inline, keyboard-accessible (`aria-expanded`), no unexplained acronyms.

## Task 3: Pick a part by comparing Good, Better, Best
**Goal:** Choose a Graphics card (GPU) without getting lost in spec tables.
1. Go to Step 3 of 8 (**Choose a Graphics card (GPU)**).
2. Scan the 3 cards labelled **Good**, **Better**, **Best** with one-line reasons and Ksh prices.
3. Click **Details** on one card to check what **VRAM** means (*"VRAM (memory for graphics): 8GB GDDR6"*).
4. Click **Choose** on your preferred card, then click **Next**.
5. **Check:** Spec tables are hidden by default; every term inside Details is explained in plain words.

## Task 4: Skip a step you are unsure about
**Goal:** Move past a step without making a wrong choice.
1. On Step 6 of 8 (**Choose a Case**), click **Skip, use our recommendation**.
2. **Check:** Wizard picks a compatible case automatically, updates the running total at the top, and moves to Step 7 of 8 (**Power supply (PSU)**) where a compatible PSU is already picked.

## Task 5: Review and change a hidden compatibility part (Advanced)
**Goal:** Verify everything before sending on WhatsApp, and test changing an auto-picked part.
1. On Step 8 of 8 (**Review your build**), check all 6 main parts, total price, and free Nairobi assembly note.
2. Open **Advanced: Motherboard & Cooling (auto-picked for compatibility)** and click **Change** next to Cooling.
3. Switch between the compatible air cooler and liquid cooler and confirm the total updates.
4. Refresh the page and confirm `sessionStorage` restores the exact step and build.
5. Click **Copy share link** and **Start over** (inline confirm) to verify quiet secondary actions.
