<?php
declare(strict_types=1);

final class BookRepository {
    public function __construct(private PDO $pdo) {}
    public function find(int $id): array|false {
        $stmt=$this->pdo->prepare('SELECT b.*,u.name AS owner_name FROM books b JOIN users u ON b.user_id=u.id WHERE b.id=?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function search(array $filters, int $page): array {
        $where=[]; $params=[];
        if ($filters['q'] !== '') {
            $where[]='(b.title LIKE ? ESCAPE \'!\' OR b.author LIKE ? ESCAPE \'!\')';
            $q='%'.str_replace(['!','%','_'],['!!','!%','!_'],$filters['q']).'%';
            $params[]=$q; $params[]=$q;
        }
        foreach (['genre','year','status'] as $key) {
            if ($filters[$key] !== '') {
                $column=['genre'=>'genre','year'=>'publication_year','status'=>'status'][$key];
                $where[]='b.'.$column.'=?'; $params[]=$filters[$key];
            }
        }
        $clause=$where ? ' WHERE '.implode(' AND ',$where) : '';
        $stmt=$this->pdo->prepare('SELECT COUNT(*) FROM books b'.$clause);
        $stmt->execute($params); $total=(int)$stmt->fetchColumn();
        $pages=max(1,(int)ceil($total/9)); $page=min($page,$pages);
        // SQL identifiers cannot be bound; only fixed allowlisted literals are used.
        $sorts=['newest'=>'b.created_at DESC,b.id DESC','title'=>'b.title ASC,b.id ASC','year'=>'b.publication_year DESC,b.id DESC','rating'=>'b.rating DESC,b.id DESC'];
        $sort=$sorts[$filters['sort']] ?? $sorts['newest'];
        $stmt=$this->pdo->prepare('SELECT b.*,u.name AS owner_name FROM books b JOIN users u ON u.id=b.user_id'.$clause.' ORDER BY '.$sort.' LIMIT 9 OFFSET '.(($page-1)*9));
        $stmt->execute($params);
        return ['books'=>$stmt->fetchAll(),'total'=>$total,'pages'=>$pages,'page_number'=>$page];
    }
    public function stats(): array {
        return $this->pdo->query('SELECT COUNT(*) AS total,COUNT(DISTINCT author) AS authors,COUNT(DISTINCT genre) AS genres FROM books')->fetch();
    }
    public function autocomplete(string $q): array {
        $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
        $stmt=$this->pdo->prepare('SELECT id,title,author FROM books WHERE title LIKE ? ESCAPE \'!\' OR author LIKE ? ESCAPE \'!\' ORDER BY title LIMIT 6');
        $stmt->execute([$pattern,$pattern]); return $stmt->fetchAll();
    }
    private function values(array $b): array {
        return [$b['title'],$b['author'],$b['genre'],(int)$b['publication_year'],$b['isbn'] ?: null,$b['description'],$b['status'],$b['rating'] === '' ? null : (int)$b['rating'],$b['cover_style']];
    }
    public function create(array $book,int $userId): int {
        $stmt=$this->pdo->prepare('INSERT INTO books (title,author,genre,publication_year,isbn,description,status,rating,cover_style,user_id) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([...$this->values($book),$userId]);
        return (int)$this->pdo->lastInsertId();
    }
    public function update(int $id,array $book,int $userId): void {
        $stmt=$this->pdo->prepare('UPDATE books SET title=?,author=?,genre=?,publication_year=?,isbn=?,description=?,status=?,rating=?,cover_style=? WHERE id=? AND user_id=?');
        $stmt->execute([...$this->values($book),$id,$userId]);
    }
    public function delete(int $id,int $userId): void {
        $stmt=$this->pdo->prepare('DELETE FROM books WHERE id=? AND user_id=?');
        $stmt->execute([$id,$userId]);
    }
}
