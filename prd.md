This Product Requirements Document (PRD) outlines the development of **KataCari**, a PHP-based utility designed to help users explore the Indonesian language through morphological filtering.

---

## 1. Product Overview

**KataCari** is a responsive web application that allows users to filter Indonesian words based on specific prefixes and suffixes. It is designed for educators, linguists, and word-game enthusiasts who need to isolate specific grammatical structures (e.g., words starting with *me-* or ending with *-kan*).

### Goal

To provide a clean, fast, and "memory-aware" search tool that ensures a non-repetitive discovery process by tracking and excluding previously viewed words.

---

## 2. User Features & Requirements

### 2.1 Search & Filtering

* **Prefix Input:** A text field to filter words starting with specific characters (e.g., "ber", "ke").
* **Suffix Input:** A text field to filter words ending with specific characters (e.g., "an", "i").
* **Combined Logic:** Users can search by prefix, suffix, or both simultaneously.
* **Case Insensitivity:** The search should treat "Makan" and "makan" as identical.

### 2.2 Memory Management (The "Used Word" Tracker)

* **Exclusion Logic:** Once a word is displayed in the search results, the system must flag it as "used."
* **Persistence:** These "used" words must not appear in any future searches during the current session.
* **Reset Functionality:** A prominent "Reset History" button that clears the list of used words, making the entire database available again.

### 2.3 User Interface (UI)

* **Responsive Design:** Optimized for both Desktop and Mobile browsers using a CSS framework (e.g., Bootstrap or Tailwind).
* **Results Display:** A clean list or grid view showing matching words.
* **Empty State:** Clear messaging when no words match the criteria or when all matching words have already been "used."

---

## 3. Technical Specifications

### 3.1 Backend & Data

* **Language:** PHP 8.x
* **Data Source:** `indolist_1.0.0.txt`.
* *Note: The script should parse this file into an array or temporary indexed structure for fast lookups.*


* **Session Handling:** PHP `$_SESSION` will be used to store the array of "used" word IDs or strings to maintain state without requiring a SQL database.

### 3.2 Logic Flow

| Component | Logic Description |
| --- | --- |
| **Parser** | Reads `indolist_1.0.0.txt` and trims whitespace. |
| **Filter** | Uses `str_starts_with()` and `str_ends_with()` (or Regex) to match inputs. |
| **Deduplicator** | Uses `array_diff()` to remove words currently stored in the "used" session. |
| **Storage** | Appends newly displayed words to `$_SESSION['used_words']`. |

---

## 4. Functional Requirements

| ID | Requirement | Priority |
| --- | --- | --- |
| **FR-01** | System must load words from `indolist_1.0.0.txt` on execution. | High |
| **FR-02** | System must filter by prefix (starts with). | High |
| **FR-03** | System must filter by suffix (ends with). | High |
| **FR-04** | Displayed words must be added to a "hidden" session list. | High |
| **FR-05** | Words in the "hidden" list must be filtered out of future results. | High |
| **FR-06** | "Reset" button must clear the session list and refresh the page. | Medium |

---

## 5. Non-Functional Requirements

* **Performance:** Search results should render in under 200ms for a standard word list.
* **Usability:** Minimalist, "Google-esque" interface to focus on word discovery.
* **Security:** Sanitize inputs to prevent basic script injection, though the scope is limited to local text processing.

---

## 6. Project Success Metrics

* **Accuracy:** 100% match rate based on the provided text file.
* **Zero Duplication:** Users should never see the same word twice in one session unless the reset button is pressed.

---

Would you like me to generate the **PHP source code** and a basic **HTML/CSS template** based on this PRD?