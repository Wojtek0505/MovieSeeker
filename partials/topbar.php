<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-mark">M</span> MovieSeeker</a>

    <div class="title-search" id="titleSearch">
        <label class="sr-only" for="titleSearchInput">Szukaj filmu po tytule</label>
        <input
            id="titleSearchInput"
            type="search"
            placeholder="Szukaj filmu po tytule..."
            autocomplete="off"
            maxlength="100"
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="titleSuggestions"
        >
        <ul id="titleSuggestions" class="title-suggestions" role="listbox" hidden></ul>
    </div>
</header>
