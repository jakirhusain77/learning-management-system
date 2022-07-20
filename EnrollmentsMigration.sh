#!/bin/bash
startValue=30
limitValue=400
chunkValue=30
for i in `seq $startValue $chunkValue $limitValue`
do
	offsetStart=$(expr $i - $chunkValue)
	echo "Running Command => php artisan data:migrate-package-enrollments-from-$offsetStart-to-$i"
	php artisan data:migrate-package-enrollments-from-$offsetStart-to-$i
	sleep 1
done