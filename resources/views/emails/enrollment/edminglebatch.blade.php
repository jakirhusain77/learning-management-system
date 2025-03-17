                                            @include('emails.includes.header')


                                            <tr>
                                                <td>
                                                    <table width="100%" bgcolor="#F8F8F8" border="0" cellspacing="0" cellpadding="0">
                                                        <tbody>
                                                            <tr>
                                                                <td width="50" class="em_hide">&nbsp;</td>
                                                                <td valign="top" class="em_side_space">
                                                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">

                                                                        <tbody>
                                                                            <tr>
                                                                                <td height="45" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>


                                                                            <tr>
                                                                                <td class="em_dark_grey_txt" style="font-family:'poppins', Avenir, Arial, sans-serif;font-size:30px;text-align:center;color:#000000;font-weight:700; ">
                                                                                <?php if($batchCreated)
                                                                                     {$existingBatchCount=$existingBatchCount+1;
                                                                                      echo 'Edmingle batch has been created'.'<br>';
                                                                                       echo 'The new batch assign in edmingle to '.$existingBatchCount .' student out of' .$enrollmentCount .' student'.'<br>';
                                                                                       echo 'Previous batch has been removed from edmingle to'.$remove. ' student Out Of ' .$enrollmentCount.' student'.'<br>';
                                                                                    }
                                                                                    else{
                                                                                        echo 'The batch assign in edmingle to'. $existingBatchCount.' student out of'. $enrollmentCount. ' student'.'<br>';
                                                                                        echo 'Previous batch has been removed from edmingle to'.$remove. ' student Out Of ' .$enrollmentCount.' student';
                                                                                    }
                                                                                    ?>
                                                                                   

                                                                                </td>
                                                                            </tr>

                                                                            <tr>
                                                                                <td height="50" style="line-height:1px;font-size:1px;">
                                                                                    &nbsp;
                                                                                </td>
                                                                            </tr>


                                                                        </tbody>
                                                                    </table>
                                                                </td>

                                                                <td width="50" class="em_hide">&nbsp;</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>


                                            

                                            @include('emails.includes.footer')
                                        </tbody>
                                    </table>
                                </td>
                            </tr>


                            <tr>
                                <td height="10" style="line-height:1px;font-size:1px;">&nbsp;</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div style="display:none; white-space:nowrap; font:20px courier; color:#ffffff; background-color:#ffffff;">- - - - -
        - - - - - - - - - - - - - - - - - -
    </div>


</body>

</html>