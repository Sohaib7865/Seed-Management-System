package seedsearch;

import com.sun.net.httpserver.Headers;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpHandler;
import com.sun.net.httpserver.HttpServer;

import java.io.IOException;
import java.io.OutputStream;
import java.net.InetSocketAddress;
import java.net.URI;
import java.net.URLDecoder;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.Comparator;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

public final class SeedSearchServer {

    private static final int DEFAULT_PORT = 8099;

    // Array-based storage (in-memory)
    private final SeedItem[] items;

    public SeedSearchServer(SeedItem[] items) {
        this.items = items == null ? new SeedItem[0] : Arrays.copyOf(items, items.length);
    }

    public static void main(String[] args) throws Exception {
        int port = DEFAULT_PORT;
        if (args != null && args.length > 0) {
            try {
                port = Integer.parseInt(args[0]);
            } catch (NumberFormatException ignored) {
                port = DEFAULT_PORT;
            }
        }

        // Demo dataset (used if you call the server directly)
        SeedItem[] seedData = new SeedItem[] {
                new SeedItem("1", "Wheat Seed", "Grain", 120.0, 50),
                new SeedItem("2", "Rice Seed", "Grain", 95.0, 80),
                new SeedItem("3", "Tomato Seed", "Vegetable", 35.0, 120),
                new SeedItem("4", "Sunflower Seed", "Flower", 60.0, 40),
                new SeedItem("5", "Corn Seed", "Grain", 110.0, 70)
        };

        SeedSearchServer app = new SeedSearchServer(seedData);
        app.start(port);
    }

    public void start(int port) throws IOException {
        HttpServer server = HttpServer.create(new InetSocketAddress("127.0.0.1", port), 0);
        server.createContext("/health", new HealthHandler());
        server.createContext("/search", new SearchHandler(items));
        server.createContext("/suggest", new SuggestHandler(items));
        server.setExecutor(null);
        server.start();
        System.out.println("SeedSearchServer running on http://127.0.0.1:" + port);
    }

    private static final class HealthHandler implements HttpHandler {
        @Override
        public void handle(HttpExchange exchange) throws IOException {
            writeJson(exchange, 200, "{\"ok\":true}");
        }
    }

    private static final class SearchHandler implements HttpHandler {
        private final SeedItem[] items;

        SearchHandler(SeedItem[] items) {
            this.items = items == null ? new SeedItem[0] : Arrays.copyOf(items, items.length);
        }

        @Override
        public void handle(HttpExchange exchange) throws IOException {
            String method = exchange.getRequestMethod();
            if (!"GET".equalsIgnoreCase(method) && !"POST".equalsIgnoreCase(method)) {
                writeJson(exchange, 405, "{\"error\":\"method_not_allowed\"}");
                return;
            }

            URI uri = exchange.getRequestURI();
            Map<String, String> q = parseQuery(uri.getRawQuery());

            String query = q.getOrDefault("q", "");
            String sortKey = q.getOrDefault("sort", "name");
            String sortDir = q.getOrDefault("dir", "asc");

            SeedItem[] sourceItems = items;
            if ("POST".equalsIgnoreCase(method)) {
                String body = new String(exchange.getRequestBody().readAllBytes(), StandardCharsets.UTF_8);
                SeedItem[] posted = parseTsvItems(body);
                if (posted.length > 0) {
                    sourceItems = posted;
                }
            }

            List<SeedItem> matched = new ArrayList<>();
            for (SeedItem item : sourceItems) {
                if (item != null && item.matchesQuery(query)) {
                    matched.add(item);
                }
            }

            matched.sort(makeComparator(sortKey, sortDir));

            String json = toJsonResponse(query, sortKey, sortDir, matched);
            writeJson(exchange, 200, json);
        }

        private static Comparator<SeedItem> makeComparator(String sortKey, String sortDir) {
            String key = sortKey == null ? "name" : sortKey.trim().toLowerCase();
            boolean desc = sortDir != null && sortDir.trim().equalsIgnoreCase("desc");

            Comparator<SeedItem> cmp;
            switch (key) {
                case "price":
                    cmp = Comparator.comparingDouble(SeedItem::getPrice);
                    break;
                case "stock":
                    cmp = Comparator.comparingInt(SeedItem::getStock);
                    break;
                case "category":
                    cmp = Comparator.comparing(s -> s.getCategory().toLowerCase());
                    break;
                case "id":
                    cmp = Comparator.comparing(SeedItem::getId);
                    break;
                case "name":
                default:
                    cmp = Comparator.comparing(s -> s.getName().toLowerCase());
                    break;
            }

            return desc ? cmp.reversed() : cmp;
        }

        private static String toJsonResponse(String query, String sort, String dir, List<SeedItem> matched) {
            StringBuilder sb = new StringBuilder();
            sb.append('{');
            sb.append("\"query\":").append(jsonString(query)).append(',');
            sb.append("\"sort\":").append(jsonString(sort)).append(',');
            sb.append("\"dir\":").append(jsonString(dir)).append(',');
            sb.append("\"count\":").append(matched.size()).append(',');
            sb.append("\"ids\":[");
            for (int i = 0; i < matched.size(); i++) {
                if (i > 0) sb.append(',');
                sb.append(jsonString(matched.get(i).getId()));
            }
            sb.append("]}");
            return sb.toString();
        }

        private static Map<String, String> parseQuery(String rawQuery) {
            Map<String, String> map = new HashMap<>();
            if (rawQuery == null || rawQuery.isEmpty()) return map;

            String[] pairs = rawQuery.split("&");
            for (String pair : pairs) {
                if (pair.isEmpty()) continue;
                int idx = pair.indexOf('=');
                String k = idx >= 0 ? pair.substring(0, idx) : pair;
                String v = idx >= 0 ? pair.substring(idx + 1) : "";
                k = urlDecode(k);
                v = urlDecode(v);
                map.put(k, v);
            }
            return map;
        }

        private static String urlDecode(String s) {
            try {
                return URLDecoder.decode(s, StandardCharsets.UTF_8);
            } catch (Exception e) {
                return s;
            }
        }

        private static SeedItem[] parseTsvItems(String body) {
            if (body == null || body.isEmpty()) return new SeedItem[0];

            String[] lines = body.split("\\r?\\n");
            List<SeedItem> list = new ArrayList<>();
            for (String line : lines) {
                if (line == null) continue;
                String trimmed = line.trim();
                if (trimmed.isEmpty()) continue;

                String[] parts = trimmed.split("\\t", -1);
                if (parts.length < 5) continue;

                String id = parts[0];
                String name = parts[1];
                String category = parts[2];

                double price = 0.0;
                try {
                    price = Double.parseDouble(parts[3]);
                } catch (Exception ignored) {
                    price = 0.0;
                }

                int stock = 0;
                try {
                    stock = Integer.parseInt(parts[4]);
                } catch (Exception ignored) {
                    stock = 0;
                }

                list.add(new SeedItem(id, name, category, price, stock));
            }

            return list.toArray(new SeedItem[0]);
        }
    }

    private static final class SuggestHandler implements HttpHandler {
        private final SeedItem[] items;

        SuggestHandler(SeedItem[] items) {
            this.items = items == null ? new SeedItem[0] : Arrays.copyOf(items, items.length);
        }

        @Override
        public void handle(HttpExchange exchange) throws IOException {
            String method = exchange.getRequestMethod();
            if (!"GET".equalsIgnoreCase(method) && !"POST".equalsIgnoreCase(method)) {
                writeJson(exchange, 405, "{\"error\":\"method_not_allowed\"}");
                return;
            }

            URI uri = exchange.getRequestURI();
            Map<String, String> q = parseQuery(uri.getRawQuery());
            String query = q.getOrDefault("q", "");
            int limit = 10;
            try {
                String limStr = q.getOrDefault("limit", "10");
                limit = Integer.parseInt(limStr);
            } catch (Exception ignored) {
                limit = 10;
            }

            SeedItem[] sourceItems = items;
            if ("POST".equalsIgnoreCase(method)) {
                String body = new String(exchange.getRequestBody().readAllBytes(), StandardCharsets.UTF_8);
                SeedItem[] posted = parseTsvItems(body);
                if (posted.length > 0) {
                    sourceItems = posted;
                }
            }

            List<String> suggestions = makeSuggestions(sourceItems, query, limit);
            StringBuilder sb = new StringBuilder();
            sb.append('{');
            sb.append("\"query\":").append(jsonString(query)).append(',');
            sb.append("\"count\":").append(suggestions.size()).append(',');
            sb.append("\"texts\":[");
            for (int i = 0; i < suggestions.size(); i++) {
                if (i > 0) sb.append(',');
                sb.append(jsonString(suggestions.get(i)));
            }
            sb.append("]}");
            writeJson(exchange, 200, sb.toString());
        }

        private static Map<String, String> parseQuery(String rawQuery) {
            Map<String, String> map = new HashMap<>();
            if (rawQuery == null || rawQuery.isEmpty()) return map;
            String[] pairs = rawQuery.split("&");
            for (String pair : pairs) {
                if (pair.isEmpty()) continue;
                int idx = pair.indexOf('=');
                String k = idx >= 0 ? pair.substring(0, idx) : pair;
                String v = idx >= 0 ? pair.substring(idx + 1) : "";
                k = urlDecode(k);
                v = urlDecode(v);
                map.put(k, v);
            }
            return map;
        }

        private static String urlDecode(String s) {
            try {
                return URLDecoder.decode(s, StandardCharsets.UTF_8);
            } catch (Exception e) {
                return s;
            }
        }

        private static SeedItem[] parseTsvItems(String body) {
            if (body == null || body.isEmpty()) return new SeedItem[0];
            String[] lines = body.split("\\r?\\n");
            List<SeedItem> list = new ArrayList<>();
            for (String line : lines) {
                if (line == null) continue;
                String trimmed = line.trim();
                if (trimmed.isEmpty()) continue;
                String[] parts = trimmed.split("\\t", -1);
                if (parts.length < 5) continue;
                String id = parts[0];
                String name = parts[1];
                String category = parts[2];
                double price = 0.0;
                try {
                    price = Double.parseDouble(parts[3]);
                } catch (Exception ignored) {
                    price = 0.0;
                }
                int stock = 0;
                try {
                    stock = Integer.parseInt(parts[4]);
                } catch (Exception ignored) {
                    stock = 0;
                }
                list.add(new SeedItem(id, name, category, price, stock));
            }
            return list.toArray(new SeedItem[0]);
        }

        private static List<String> makeSuggestions(SeedItem[] items, String query, int limit) {
            String q = query == null ? "" : query.trim().toLowerCase();
            List<Suggestion> buf = new ArrayList<>();

            Stack<SeedItem> stack = new Stack<>();
            for (SeedItem it : items) {
                if (it != null) {
                    stack.push(it);
                }
            }
            List<SeedItem> list = new ArrayList<>();
            while (!stack.isEmpty()) {
                list.add(stack.pop());
            }

            SinglyLinkedList<String> categories = new SinglyLinkedList<>();
            for (SeedItem it : list) {
                String name = it.getName();
                String cat = it.getCategory();
                if (name != null && !name.trim().isEmpty()) {
                    int score = score(name, q, true, it.getStock());
                    if (score > 0) {
                        buf.add(new Suggestion(name, score));
                    }
                }
                if (cat != null && !cat.trim().isEmpty()) {
                    categories.add(cat);
                }
            }

            List<String> cats = categories.toList();
            for (String c : cats) {
                int score = score(c, q, false, 0);
                if (score > 0) {
                    buf.add(new Suggestion(c, score));
                }
            }

            Comparator<Suggestion> cmp = Comparator.<Suggestion>comparingInt(s -> s.score).reversed()
                    .thenComparing(s -> s.text.toLowerCase());

            Sorter.quickSort(buf, cmp);

            List<String> out = new ArrayList<>();
            for (Suggestion s : buf) {
                if (!containsIgnoreCase(out, s.text)) {
                    out.add(s.text);
                }
                if (out.size() >= limit) break;
            }
            return out;
        }

        private static int score(String text, String q, boolean isSeed, int stock) {
            if (q == null || q.isEmpty()) {
                return 0;
            }
            String t = text == null ? "" : text.trim().toLowerCase();
            if (t.isEmpty()) {
                return 0;
            }
            int base = isSeed ? 100 : 50;
            int match = 0;
            if (t.startsWith(q)) {
                match = 30;
            } else if (t.contains(q)) {
                match = 10;
            } else {
                return 0;
            }
            int stockBoost = stock > 0 ? 5 : 0;
            return base + match + stockBoost;
        }
    }

    private static final class Suggestion {
        final String text;
        final int score;
        Suggestion(String text, int score) {
            this.text = text == null ? "" : text;
            this.score = score;
        }
    }

    private static final class Stack<T> {
        private final ArrayList<T> data = new ArrayList<>();
        void push(T v) { data.add(v); }
        T pop() { return data.remove(data.size() - 1); }
        boolean isEmpty() { return data.isEmpty(); }
    }

    private static final class SinglyLinkedList<T> {
        private Node<T> head;
        void add(T v) {
            Node<T> n = new Node<>();
            n.v = v;
            if (head == null) {
                head = n;
            } else {
                Node<T> p = head;
                while (p.next != null) p = p.next;
                p.next = n;
            }
        }
        List<T> toList() {
            ArrayList<T> out = new ArrayList<>();
            Node<T> p = head;
            while (p != null) {
                out.add(p.v);
                p = p.next;
            }
            return out;
        }
        private static final class Node<T> {
            T v;
            Node<T> next;
        }
    }

    private static final class Sorter {
        static <T> void quickSort(List<T> list, Comparator<T> cmp) {
            if (list == null || list.size() < 2) return;
            quickSortImpl(list, cmp, 0, list.size() - 1);
        }
        private static <T> void quickSortImpl(List<T> a, Comparator<T> cmp, int lo, int hi) {
            if (lo >= hi) return;
            int p = partition(a, cmp, lo, hi);
            quickSortImpl(a, cmp, lo, p - 1);
            quickSortImpl(a, cmp, p + 1, hi);
        }
        private static <T> int partition(List<T> a, Comparator<T> cmp, int lo, int hi) {
            T pivot = a.get(hi);
            int i = lo;
            for (int j = lo; j < hi; j++) {
                if (cmp.compare(a.get(j), pivot) <= 0) {
                    swap(a, i, j);
                    i++;
                }
            }
            swap(a, i, hi);
            return i;
        }
        private static <T> void swap(List<T> a, int i, int j) {
            T t = a.get(i);
            a.set(i, a.get(j));
            a.set(j, t);
        }
    }

    private static boolean containsIgnoreCase(List<String> list, String s) {
        String needle = s == null ? "" : s.trim().toLowerCase();
        if (needle.isEmpty()) return true;
        ArrayList<String> copy = new ArrayList<>();
        for (String it : list) copy.add(it == null ? "" : it.toLowerCase());
        Sorter.quickSort(copy, Comparator.naturalOrder());
        int lo = 0, hi = copy.size() - 1;
        while (lo <= hi) {
            int mid = (lo + hi) >>> 1;
            int c = copy.get(mid).compareTo(needle);
            if (c == 0) return true;
            if (c < 0) lo = mid + 1; else hi = mid - 1;
        }
        return false;
    }

    private static void writeJson(HttpExchange exchange, int status, String json) throws IOException {
        Headers headers = exchange.getResponseHeaders();
        headers.set("Content-Type", "application/json; charset=utf-8");
        headers.set("Access-Control-Allow-Origin", "*");

        byte[] bytes = json.getBytes(StandardCharsets.UTF_8);
        exchange.sendResponseHeaders(status, bytes.length);
        try (OutputStream os = exchange.getResponseBody()) {
            os.write(bytes);
        }
    }

    private static String jsonString(String s) {
        if (s == null) return "\"\"";
        StringBuilder sb = new StringBuilder();
        sb.append('"');
        for (int i = 0; i < s.length(); i++) {
            char c = s.charAt(i);
            switch (c) {
                case '"': sb.append("\\\""); break;
                case '\\': sb.append("\\\\"); break;
                case '\n': sb.append("\\n"); break;
                case '\r': sb.append("\\r"); break;
                case '\t': sb.append("\\t"); break;
                default:
                    if (c < 0x20) {
                        sb.append(String.format("\\u%04x", (int) c));
                    } else {
                        sb.append(c);
                    }
            }
        }
        sb.append('"');
        return sb.toString();
    }
}
