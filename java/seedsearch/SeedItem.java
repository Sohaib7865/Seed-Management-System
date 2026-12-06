package seedsearch;

public final class SeedItem {
    private final String id;
    private final String name;
    private final String category;
    private final double price;
    private final int stock;

    public SeedItem(String id, String name, String category, double price, int stock) {
        this.id = id == null ? "" : id;
        this.name = name == null ? "" : name;
        this.category = category == null ? "" : category;
        this.price = price;
        this.stock = stock;
    }

    public String getId() {
        return id;
    }

    public String getName() {
        return name;
    }

    public String getCategory() {
        return category;
    }

    public double getPrice() {
        return price;
    }

    public int getStock() {
        return stock;
    }

    public boolean matchesQuery(String query) {
        if (query == null) return true;
        String q = query.trim().toLowerCase();
        if (q.isEmpty()) return true;
        String hay = (name + " " + category).toLowerCase();
        return hay.contains(q);
    }
}
