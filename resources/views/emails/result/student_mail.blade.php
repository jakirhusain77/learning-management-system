                            @include('emails.includes.header')


                            <tr>
                                <td>
                                    <table width="100%" bgcolor="#F8F8F8" border="0" cellspacing="0"
                                           cellpadding="0">
                                        <tbody>
                                        <tr>
                                            <td width="50" class="em_hide">&nbsp;</td>
                                            <td valign="top" class="em_side_space">
                                                <table width="100%" border="0" cellspacing="0"
                                                       cellpadding="0">

                                                    <tbody>
                                                    <tr>
                                                        <td height="45"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>


                                                    <tr>
                                                        <td class="em_dark_grey_txt"
                                                            style="font-family:'poppins', Avenir, Arial, sans-serif;font-size:30px;text-align:center;color:#000000;font-weight:700; ">

                                                            Hello, {{$data['studentName']}}

                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td height="12"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td class="nopad"
                                                            style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:center;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">

                                                            The results have been declared for the following code and
                                                            Topic. <br />

                                                            Details are given below !
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td height="12"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td class="nopad"
                                                            style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:center;padding-left:10px;padding-right:10px;color:#000000;line-height:24px;font-weight:600;-moz-osx-font-smoothing: grayscale;">
                                                            Enrollment No : {{$data['enrollment_no']}}<br />
                                                            Assignment submitted by you on the topic,
                                                            "{{$data['resultTopic']}}" has
                                                            been evaluated <br /> <br />
                                                            
                                                            @foreach($data['scores'] as $key => $val)
                                                                The score of Exercise {{$val['serial_number']}}
                                                                = {{$val['obtain_marks']}} <br>
                                                            @endforeach
                                                        </td>
                                                        
                                                    </tr>


                                                    <tr>
                                                        <td height="50"
                                                            style="line-height:1px;font-size:1px;">
                                                            &nbsp;
                                                        </td>
                                                    </tr> 
                                                 
                                                 <tr>
                                                        <td height="50"
                                                            style="line-height:1px;font-size:1px;">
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

                            <tr>
                                <td class="nopad"
                                style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:center;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">
                                
                                                                                    Kindly find your detailed feedback here by login the portal below
                                </br>
                                                                                        <a target="_blank"
                                                                                        style="text-decoration:none;color:#EC1C24;"
                                                                                        href="https://myassignments.lawsikho.in">myassignments.lawsikho.in</a>
                                                                                    
                                </td>
                            </tr>

                            <tr>
                                <td height="50"
                                    style="line-height:1px;font-size:1px;">
                                    &nbsp;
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
