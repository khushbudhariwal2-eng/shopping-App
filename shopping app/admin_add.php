<?php include "config.php"; ?>

<?php
if (isset($_POST['submit'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $category = $_POST['category'];

    // image upload
    $image = $_FILES['image']['name'];
    $path = "uploads/" . $image;

    move_uploaded_file($_FILES['image']['tmp_name'], $path);

    $sql = "INSERT INTO products (name, price, category, image)
            VALUES ('$name', '$price', '$category', '$path')";
    $connect->query($sql);

    echo "<script>alert('Product Added Successfully');</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Product</title>
     <style>
        body {
            font-family: Arial;
            background: #f5f7fa;
            padding: 40px;
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }

        form {
            width: 350px;
            margin: auto;
            padding: 25px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin-bottom: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
        }

        input:focus, select:focus {
            border-color: #4a90e2;
            outline: none;
            box-shadow: 0 0 4px rgba(74,144,226,0.4);
        }

        button {
            width: 100%;
            padding: 12px;
            background: #28a745;
            font-size: 16px;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.3s;
        }

        button:hover {
            background: #218838;
        }
    </style>
</head>
<body>

<h2>Add New Product</h2>

<form method="POST" enctype="multipart/form-data">
    <input type="text" name="name" placeholder="Product Name" required>
    <input type="number" name="price" placeholder="Price" required>

    <select name="category">
        <option>Electronics</option>
        <option>Clothes</option>
        <option>Groceries</option>
        
    </select>

    <input type="file" name="image" required>

    <button type="submit" name="submit">Add Product</button>
</form>

</body>
</html>
